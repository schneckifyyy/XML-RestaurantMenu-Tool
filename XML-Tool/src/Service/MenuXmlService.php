<?php

namespace App\Service;

use App\Dto\MenuItem;
use DOMDocument;
use DOMElement;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MenuXmlService
{
    private string $activeMenuKey;

    public function __construct(
        private readonly string $menuXmlPath, // acts as immutable template path
    ) {
        $this->activeMenuKey = '';
    }

    public function getActiveMenuKey(): string
    {
        return $this->activeMenuKey;
    }

    /**
     * @return list<array{key:string,label:string,filename:string}>
     */
    public function getAvailableMenus(): array
    {
        // Menüs liegen in einem separaten Unterordner, damit die Template-Datei
        // nicht versehentlich bearbeitet oder in der Auswahl angezeigt wird.
        $baseDir = \dirname($this->menuXmlPath).'/menus';
        $menus = [];

        if (!is_dir($baseDir)) {
            return [];
        }

        foreach (scandir($baseDir) ?: [] as $file) {
            if (!is_string($file) || $file === '.' || $file === '..') {
                continue;
            }

            if (!str_ends_with($file, '.xml')) {
                continue;
            }

            $key = pathinfo($file, PATHINFO_FILENAME);
            $menus[] = [
                'key' => $key,
                'label' => $key,
                'filename' => $file,
            ];
        }

        usort($menus, static fn (array $a, array $b) => $a['label'] <=> $b['label']);

        return $menus;
    }

    public function setActiveMenu(string $key): void
    {
        $this->activeMenuKey = $this->sanitizeKey($key);
    }

    public function getActiveMenuPath(): string
    {
        return $this->resolveActiveMenuPath();
    }

    public function importMenu(string $key, string $sourcePath): string
    {
        $key = $this->sanitizeKey($key);

        if ($key === '') {
            throw new RuntimeException('Ungültiger Menüname.');
        }

        $targetPath = $this->buildPathForKey($key);

        if (!is_file($sourcePath)) {
            throw new RuntimeException('Hochgeladene Datei wurde nicht gefunden.');
        }

        if (!@copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Menüdatei konnte nicht gespeichert werden.');
        }

        return $key;
    }

    public function createFromTemplate(string $newKey, ?string $templateKey = null): string
    {
        $newKey = $this->sanitizeKey($newKey);

        if ($newKey === '') {
            throw new RuntimeException('Ungültiger Menüname.');
        }

        $templateKey = $templateKey ? $this->sanitizeKey($templateKey) : null;
        $sourcePath = $templateKey === null
            ? $this->menuXmlPath
            : $this->buildPathForKey($templateKey);

        if (!is_file($sourcePath)) {
            throw new RuntimeException(sprintf('Vorlagen-Menü "%s" wurde nicht gefunden.', $templateKey));
        }

        $targetPath = $this->buildPathForKey($newKey);

        if (is_file($targetPath)) {
            throw new RuntimeException('Es existiert bereits ein Menü mit diesem Namen.');
        }

        if (!@copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Neues Menü konnte nicht erstellt werden.');
        }

        return $newKey;
    }

    /**
     * @return list<array{name: string, item_tag: string, items: list<array{position:int, tag:string, name:string, allergene:string, preis:string, beschreibung:string}>}>
     */
    public function getSections(): array
    {
        $dom = $this->loadDom();
        $root = $dom->documentElement;

        if (!$root instanceof DOMElement) {
            return [];
        }

        $sections = [];

        foreach ($root->childNodes as $sectionNode) {
            if (!$sectionNode instanceof DOMElement) {
                continue;
            }

            $items = [];
            $position = 0;

            foreach ($sectionNode->childNodes as $itemNode) {
                if (!$itemNode instanceof DOMElement) {
                    continue;
                }

                $items[] = [
                    'position' => $position++,
                    'tag' => $itemNode->tagName,
                    'name' => $this->getChildValue($itemNode, 'Name'),
                    'allergene' => $this->getChildValue($itemNode, 'Allergene'),
                    'preis' => $this->getChildValue($itemNode, 'Preis'),
                    'beschreibung' => $this->getChildValue($itemNode, 'Beschreibung'),
                ];
            }

            $sections[] = [
                'name' => $sectionNode->tagName,
                'item_tag' => $this->resolveItemTag($sectionNode),
                'items' => $items,
            ];
        }

        return $sections;
    }

    /**
     * @return array<string,string>
     */
    public function getSectionChoices(): array
    {
        $choices = [];

        foreach ($this->getSections() as $section) {
            $choices[$section['name']] = $section['name'];
        }

        asort($choices);

        return $choices;
    }

    public function findItem(string $section, int $position): MenuItem
    {
        $dom = $this->loadDom();
        $sectionNode = $this->requireSectionNode($dom, $section);
        $itemNode = $this->requireItemNode($sectionNode, $position, $section);

        return MenuItem::fromArray([
            'section' => $section,
            'name' => $this->getChildValue($itemNode, 'Name'),
            'allergene' => $this->getChildValue($itemNode, 'Allergene'),
            'preis' => $this->getChildValue($itemNode, 'Preis'),
            'beschreibung' => $this->getChildValue($itemNode, 'Beschreibung'),
        ]);
    }

    public function add(MenuItem $menuItem): void
    {
        $dom = $this->loadDom();
        $sectionNode = $this->requireSectionNode($dom, (string) $menuItem->getSection());
        $itemTag = $this->resolveItemTag($sectionNode);
        $itemNode = $dom->createElement($itemTag);

        $this->upsertChild($dom, $itemNode, 'Name', $menuItem->getName());
        $this->upsertChild($dom, $itemNode, 'Allergene', $menuItem->getAllergene());
        $this->upsertChild($dom, $itemNode, 'Preis', $menuItem->getPreis());
        $this->upsertChild($dom, $itemNode, 'Beschreibung', $menuItem->getBeschreibung());

        $sectionNode->appendChild($itemNode);
        $this->saveDom($dom);
    }

    public function update(MenuItem $menuItem, string $originalSection, int $position): void
    {
        $targetSection = (string) $menuItem->getSection();

        if ($targetSection !== $originalSection) {
            $this->delete($originalSection, $position);
            $this->add($menuItem);

            return;
        }

        $dom = $this->loadDom();
        $sectionNode = $this->requireSectionNode($dom, $originalSection);
        $itemNode = $this->requireItemNode($sectionNode, $position, $originalSection);

        $this->upsertChild($dom, $itemNode, 'Name', $menuItem->getName());
        $this->upsertChild($dom, $itemNode, 'Allergene', $menuItem->getAllergene());
        $this->upsertChild($dom, $itemNode, 'Preis', $menuItem->getPreis());
        $this->upsertChild($dom, $itemNode, 'Beschreibung', $menuItem->getBeschreibung());

        $this->saveDom($dom);
    }

    public function delete(string $section, int $position): void
    {
        $dom = $this->loadDom();
        $sectionNode = $this->requireSectionNode($dom, $section);
        $itemNode = $this->requireItemNode($sectionNode, $position, $section);

        $sectionNode->removeChild($itemNode);
        $this->saveDom($dom);
    }

    public function deleteMenu(string $key): void
    {
        $key = $this->sanitizeKey($key);

        if ($key === '') {
            throw new RuntimeException('Ungültiger Menüname.');
        }

        $path = $this->buildPathForKey($key);

        if (!is_file($path)) {
            throw new RuntimeException('Menüdatei wurde nicht gefunden.');
        }

        if (!@unlink($path)) {
            throw new RuntimeException('Menüdatei konnte nicht gelöscht werden.');
        }

        if ($this->activeMenuKey === $key) {
            $this->activeMenuKey = '';
        }
    }

    private function loadDom(): DOMDocument
    {
        $path = $this->resolveActiveMenuPath();

        if (!is_file($path)) {
            throw new RuntimeException(sprintf('Menu XML file not found at "%s".', $path));
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        $dom->load($path);

        return $dom;
    }

    private function saveDom(DOMDocument $dom): void
    {
        $path = $this->resolveActiveMenuPath();
        $dom->save($path);
    }

    private function resolveActiveMenuPath(): string
    {
        return $this->buildPathForKey($this->activeMenuKey);
    }

    private function buildPathForKey(string $key): string
    {
        $baseDir = \dirname($this->menuXmlPath).'/menus';

        if (!is_dir($baseDir)) {
            @mkdir($baseDir, 0775, true);
        }

        return $baseDir.\DIRECTORY_SEPARATOR.$key.'.xml';
    }

    private function sanitizeKey(string $key): string
    {
        $key = strtolower(trim($key));
        // Replace spaces and dots with dashes
        $key = str_replace([' ', '.'], '-', $key);
        // Allow only a-z, 0-9, dash and underscore
        $key = preg_replace('/[^a-z0-9\-_]/', '', $key) ?? '';

        return trim($key, '-_');
    }

    private function requireSectionNode(DOMDocument $dom, string $section): DOMElement
    {
        $root = $dom->documentElement;

        if (!$root instanceof DOMElement) {
            throw new RuntimeException('Menu XML is missing root element.');
        }

        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $section) {
                return $child;
            }
        }

        throw new NotFoundHttpException(sprintf('Section "%s" was not found.', $section));
    }

    private function requireItemNode(DOMElement $sectionNode, int $position, string $section): DOMElement
    {
        $index = 0;

        foreach ($sectionNode->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            if ($index === $position) {
                return $child;
            }

            ++$index;
        }

        throw new NotFoundHttpException(sprintf('Entry %d for section "%s" was not found.', $position, $section));
    }

    private function getChildValue(DOMElement $parent, string $tag): string
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $tag) {
                return $this->sanitizeValue($child->textContent);
            }
        }

        return '';
    }

    private function resolveItemTag(DOMElement $sectionNode): string
    {
        foreach ($sectionNode->childNodes as $child) {
            if ($child instanceof DOMElement) {
                return $child->tagName;
            }
        }

        $sectionName = $sectionNode->tagName;

        if (str_ends_with($sectionName, 'en')) {
            return substr($sectionName, 0, -2).'e';
        }

        if (str_ends_with($sectionName, 'e')) {
            return substr($sectionName, 0, -1);
        }

        if (str_ends_with($sectionName, 's')) {
            return substr($sectionName, 0, -1);
        }

        return $sectionName.'Item';
    }

    private function upsertChild(DOMDocument $dom, DOMElement $parent, string $tag, ?string $value): void
    {
        $value = $this->sanitizeValue($value);
        $childNode = null;

        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $tag) {
                $childNode = $child;
                break;
            }
        }

        if (!$childNode) {
            $childNode = $dom->createElement($tag);
            $parent->appendChild($childNode);
        }

        while ($childNode->firstChild) {
            $childNode->removeChild($childNode->firstChild);
        }

        $childNode->appendChild($dom->createTextNode($value));
    }

    private function sanitizeValue(?string $value): string
    {
        $clean = str_replace('###', '', (string) $value);

        return trim($clean);
    }
}

