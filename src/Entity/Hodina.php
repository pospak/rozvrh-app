<?php

namespace App\Entity;

use App\Repository\HodinaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HodinaRepository::class)]
class Hodina
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $poradi = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTime $zacatek = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTime $konec = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPoradi(): ?int
    {
        return $this->poradi;
    }

    public function setPoradi(int $poradi): static
    {
        $this->poradi = $poradi;

        return $this;
    }

    public function getZacatek(): ?\DateTime
    {
        return $this->zacatek;
    }

    public function setZacatek(\DateTime $zacatek): static
    {
        $this->zacatek = $zacatek;

        return $this;
    }

    public function getKonec(): ?\DateTime
    {
        return $this->konec;
    }

    public function setKonec(\DateTime $konec): static
    {
        $this->konec = $konec;

        return $this;
    }
}
