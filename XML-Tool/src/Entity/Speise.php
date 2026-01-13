<?php

namespace App\Entity;

use App\Repository\SpeiseRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SpeiseRepository::class)]
class Speise
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $Kategorie = null;

    #[ORM\Column(length: 255)]
    private ?string $Allergene = null;

    #[ORM\Column(length: 255)]
    private ?string $Preis = null;

    #[ORM\Column(length: 255)]
    private ?string $Beschreibung = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKategorie(): ?string
    {
        return $this->Kategorie;
    }

    public function setKategorie(string $Kategorie): static
    {
        $this->Kategorie = $Kategorie;

        return $this;
    }

    public function getAllergene(): ?string
    {
        return $this->Allergene;
    }

    public function setAllergene(string $Allergene): static
    {
        $this->Allergene = $Allergene;

        return $this;
    }

    public function getPreis(): ?string
    {
        return $this->Preis;
    }

    public function setPreis(string $Preis): static
    {
        $this->Preis = $Preis;

        return $this;
    }

    public function getBeschreibung(): ?string
    {
        return $this->Beschreibung;
    }

    public function setBeschreibung(string $Beschreibung): static
    {
        $this->Beschreibung = $Beschreibung;

        return $this;
    }
}
