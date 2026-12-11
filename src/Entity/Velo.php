<?php

namespace App\Entity;

use App\Enum\EtatVelo;
use App\Repository\VeloRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Vélo du parc (VS-02). Le numéro de série est la clé primaire.
 */
#[ORM\Entity(repositoryClass: VeloRepository::class)]
#[ORM\Table(name: 'velo')]
#[UniqueEntity(fields: ['numeroSerie'], message: 'Numéro de série déjà utilisé.')]
class Velo
{
    #[ORM\Id]
    #[ORM\Column(name: 'numero_serie', length: 30)]
    #[Assert\NotBlank(message: 'Le numéro de série est obligatoire.')]
    #[Assert\Length(max: 30, maxMessage: 'Le numéro de série ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[A-Z0-9][A-Z0-9-]*$/', message: 'Le numéro de série ne peut contenir que des lettres, des chiffres et des tirets (ex. VS-1042).')]
    private ?string $numeroSerie = null;

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'La couleur est obligatoire.')]
    #[Assert\Length(max: 40, maxMessage: 'La couleur ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $couleur = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'Le type est obligatoire.')]
    #[Assert\Length(max: 60, maxMessage: 'Le type ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $type = null;

    #[ORM\Column(type: Types::ENUM, enumType: EtatVelo::class, options: ['default' => 'DISPONIBLE'])]
    #[Assert\NotNull(message: "L'état est obligatoire.")]
    private ?EtatVelo $etat = EtatVelo::DISPONIBLE;

    #[ORM\ManyToOne(inversedBy: 'velos')]
    #[ORM\JoinColumn(name: 'station_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Station $station = null;

    public function getNumeroSerie(): ?string
    {
        return $this->numeroSerie;
    }

    public function setNumeroSerie(?string $numeroSerie): static
    {
        $this->numeroSerie = null !== $numeroSerie ? mb_strtoupper(trim($numeroSerie)) : null;

        return $this;
    }

    public function getCouleur(): ?string
    {
        return $this->couleur;
    }

    public function setCouleur(?string $couleur): static
    {
        $this->couleur = null !== $couleur ? trim($couleur) : null;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = null !== $type ? trim($type) : null;

        return $this;
    }

    public function getEtat(): ?EtatVelo
    {
        return $this->etat;
    }

    public function setEtat(?EtatVelo $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getStation(): ?Station
    {
        return $this->station;
    }

    /**
     * Attention : ne met pas à jour le compteur de la station.
     * Utiliser Station::ajouterVelo() / retirerVelo() (ou VeloService).
     */
    public function setStation(?Station $station): static
    {
        $this->station = $station;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->numeroSerie;
    }
}
