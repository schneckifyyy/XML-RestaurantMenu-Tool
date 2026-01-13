<?php

namespace App\Dto;

class MenuItem
{
    public function __construct(
        private ?string $section = null,
        private ?string $name = null,
        private ?string $allergene = null,
        private ?string $preis = null,
        private ?string $beschreibung = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return (new self())
            ->setSection($data['section'] ?? null)
            ->setName($data['name'] ?? null)
            ->setAllergene($data['allergene'] ?? null)
            ->setPreis($data['preis'] ?? null)
            ->setBeschreibung($data['beschreibung'] ?? null);
    }

    public function getSection(): ?string
    {
        return $this->section;
    }

    public function setSection(?string $section): self
    {
        $this->section = $section;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getAllergene(): ?string
    {
        return $this->allergene;
    }

    public function setAllergene(?string $allergene): self
    {
        $this->allergene = $allergene;

        return $this;
    }

    public function getPreis(): ?string
    {
        return $this->preis;
    }

    public function setPreis(?string $preis): self
    {
        $this->preis = $preis;

        return $this;
    }

    public function getBeschreibung(): ?string
    {
        return $this->beschreibung;
    }

    public function setBeschreibung(?string $beschreibung): self
    {
        $this->beschreibung = $beschreibung;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'section' => $this->getSection(),
            'name' => $this->getName(),
            'allergene' => $this->getAllergene(),
            'preis' => $this->getPreis(),
            'beschreibung' => $this->getBeschreibung(),
        ];
    }
}

