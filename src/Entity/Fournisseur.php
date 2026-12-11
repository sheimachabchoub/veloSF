<?php

namespace App\Entity;

use App\Repository\FournisseurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Fournisseur de vélos (VS-03).
 * « informations » regroupe le nom et les coordonnées (ex. « CycloMed SARL — Sfax — 74 412 300 »).
 */
#[ORM\Entity(repositoryClass: FournisseurRepository::class)]
#[ORM\Table(name: 'fournisseur')]
#[UniqueEntity(fields: ['informations'], message: 'Ce fournisseur existe déjà.')]
class Fournisseur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank(message: 'Les informations du fournisseur sont obligatoires.')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Les informations doivent contenir au moins {{ limit }} caractères.', maxMessage: 'Les informations ne doivent pas dépasser {{ limit }} caractères.')]
    private ?string $informations = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInformations(): ?string
    {
        return $this->informations;
    }

    public function setInformations(?string $informations): static
    {
        // Espaces superflus supprimés pour éviter les faux doublons.
        $this->informations = null !== $informations ? preg_replace('/\s+/', ' ', trim($informations)) : null;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->informations;
    }
}
