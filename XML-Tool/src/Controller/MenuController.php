<?php

namespace App\Controller;

use App\Dto\MenuItem;
use App\Form\MenuItemType;
use App\Service\MenuXmlService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;


#[Route('/menu')]
class MenuController extends AbstractController
{
    public function __construct(
        private readonly MenuXmlService $menuXmlService,
    ) {
    }

    #[Route(name: 'app_menu_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = $request->query->get('menu');

        if (!$activeMenu && $menus !== []) {
            $activeMenu = $menus[0]['key'];
        }

        $sections = [];

        if ($activeMenu) {
            $this->menuXmlService->setActiveMenu($activeMenu);
            $sections = $this->menuXmlService->getSections();
        }

        return $this->render('menu/index.html.twig', [
            'activeMenu' => $this->menuXmlService->getActiveMenuKey(),
            'menus' => $menus,
            'sections' => $sections,
        ]);
    }

    #[Route('/new', name: 'app_menu_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        // ensure active menu is set, same logic as index()
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = $request->query->get('menu');

        if (!$activeMenu && $menus !== []) {
            $activeMenu = $menus[0]['key'];
        }

        if ($activeMenu) {
            $this->menuXmlService->setActiveMenu($activeMenu);
        }

        $menuItem = new MenuItem();
        $form = $this->createForm(MenuItemType::class, $menuItem);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->menuXmlService->add($menuItem);
                $this->addFlash('success', 'Neuer Menüeintrag wurde gespeichert.');

                return $this->redirectToRoute('app_menu_index', ['menu' => $this->menuXmlService->getActiveMenuKey()]);
            } catch (Throwable $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        return $this->render('menu/new.html.twig', [
            'form' => $form,
            'activeMenu' => $this->menuXmlService->getActiveMenuKey(),
        ]);
    }

    #[Route('/{section}/{position}/edit', name: 'app_menu_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, string $section, int $position): Response
    {
        // ensure active menu is set, same logic as index()
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = $request->query->get('menu');

        if (!$activeMenu && $menus !== []) {
            $activeMenu = $menus[0]['key'];
        }

        if ($activeMenu) {
            $this->menuXmlService->setActiveMenu($activeMenu);
        }

        try {
            $menuItem = $this->menuXmlService->findItem($section, $position);
        } catch (Throwable $exception) {
            $this->addFlash('danger', $exception->getMessage());

            return $this->redirectToRoute('app_menu_index');
        }

        $form = $this->createForm(MenuItemType::class, $menuItem);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->menuXmlService->update($menuItem, $section, $position);
                $this->addFlash('success', 'Eintrag wurde aktualisiert.');

                return $this->redirectToRoute('app_menu_index', ['menu' => $this->menuXmlService->getActiveMenuKey()]);
            } catch (Throwable $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        return $this->render('menu/edit.html.twig', [
            'form' => $form,
            'section' => $section,
            'position' => $position,
            'activeMenu' => $this->menuXmlService->getActiveMenuKey(),
        ]);
    }

    #[Route('/{section}/{position}', name: 'app_menu_delete', methods: ['POST'])]
    public function delete(Request $request, string $section, int $position): Response
    {
        // ensure active menu is set, using posted current_menu or fallback
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = $request->request->get('current_menu') ?? $request->query->get('menu');

        if (!$activeMenu && $menus !== []) {
            $activeMenu = $menus[0]['key'];
        }

        if ($activeMenu) {
            $this->menuXmlService->setActiveMenu($activeMenu);
        }

        $token = $request->request->get('_token');

        if ($this->isCsrfTokenValid(sprintf('delete_%s_%d', $section, $position), (string) $token)) {
            try {
                $this->menuXmlService->delete($section, $position);
                $this->addFlash('success', 'Eintrag wurde gelöscht.');
            } catch (Throwable $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        } else {
            $this->addFlash('danger', 'Ungültiges CSRF-Token.');
        }

        return $this->redirectToRoute('app_menu_index', ['menu' => $this->menuXmlService->getActiveMenuKey()]);
    }

    #[Route('/download', name: 'app_menu_download', methods: ['GET'])]
    public function download(Request $request): BinaryFileResponse
    {
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = $request->query->get('menu');

        if (!$activeMenu && $menus !== []) {
            $activeMenu = $menus[0]['key'];
        }

        $this->menuXmlService->setActiveMenu((string) $activeMenu);

        $path = $this->menuXmlService->getActiveMenuPath();

        $response = new BinaryFileResponse($path);
        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            basename((string) $path)
        );
        $response->headers->set('Content-Disposition', $disposition);

        return $response;
    }

    #[Route('/upload', name: 'app_menu_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        $activeMenu = $request->request->get('current_menu', '');
        $this->menuXmlService->setActiveMenu($activeMenu);

        if (!$this->isCsrfTokenValid('upload_menu', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Ungültiges CSRF-Token.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }

        $file = $request->files->get('menu_file');
        $name = (string) $request->request->get('menu_name', '');

        if (!$file) {
            $this->addFlash('danger', 'Keine Datei ausgewählt.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }

        try {
            $tmpPath = $file->getPathname();
            $key = $name !== '' ? $name : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $newKey = $this->menuXmlService->importMenu($key, $tmpPath);
            $this->addFlash('success', 'Menü wurde erfolgreich hochgeladen.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $newKey]);
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }
    }

    #[Route('/create-from-template', name: 'app_menu_create_from_template', methods: ['POST'])]
    public function createFromTemplate(Request $request): Response
    {
        $activeMenu = $request->request->get('current_menu', '');
        $this->menuXmlService->setActiveMenu($activeMenu);

        if (!$this->isCsrfTokenValid('create_menu', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Ungültiges CSRF-Token.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }

        $newName = (string) $request->request->get('new_menu_name', '');

        try {
            $newKey = $this->menuXmlService->createFromTemplate($newName, $activeMenu);
            $this->addFlash('success', 'Neues Menü wurde aus der Vorlage erstellt.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $newKey]);
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }
    }

    #[Route('/delete-menu', name: 'app_menu_delete_menu', methods: ['POST'])]
    public function deleteMenu(Request $request): Response
    {
        $menus = $this->menuXmlService->getAvailableMenus();
        $activeMenu = (string) $request->request->get('current_menu', '');

        if (!$this->isCsrfTokenValid('delete_menu', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Ungültiges CSRF-Token.');

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }

        try {
            $this->menuXmlService->deleteMenu($activeMenu);
            $this->addFlash('success', 'Menü wurde gelöscht.');

            // choose next menu (first in list) after deletion
            $remaining = $this->menuXmlService->getAvailableMenus();
            $nextMenu = $remaining[0]['key'] ?? null;

            return $this->redirectToRoute('app_menu_index', ['menu' => $nextMenu]);
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_menu_index', ['menu' => $activeMenu]);
        }
    }
}

