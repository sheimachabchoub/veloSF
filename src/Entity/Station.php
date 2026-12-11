<?php

namespace App\Entity;

use App\Repository\StationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Station du parc (VS-01).
 * nombre_velos_presents est protégé par une contrainte CHECK (>= 0) en base.
 */
#[ORM\Entity(repositoryClass: StationRepository::class)]
#[ORM\Table(name: 'station')]
#[UniqueEntity(fields: ['adresse'], message: 'Une station existe déjà à cette adresse.')]
class Station
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank(message: "L'adresse de la station est obligatoire.")]
    #[Assert\Length(max: 255, maxMessage: "L'adresse ne doit pas dépasser {{ limit }} caractères.")]
    private ?string $adresse = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero(message: 'Le nombre de vélos présents ne peut pas être négatif.')]
    private int $nombreVelosPresents = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = null !== $adresse ? trim($adresse) : null;

        return $this;
    }

    public function getNombreVelosPresents(): int
    {
        return $this->nombreVelosPresents;
    }

    public function setNombreVelosPresents(int $nombreVelosPresents): static
    {
        $this->nombreVelosPresents = $nombreVelosPresents;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->adresse;
    }
}
