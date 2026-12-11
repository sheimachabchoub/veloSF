<?php

namespace App\Entity;

use App\Repository\AcquisitionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Acquisition d'un vélo auprès d'un fournisseur.
 * Au Sprint 1, elle ne sert qu'à la règle de suppression de VS-03 (pas d'écran de gestion).
 */
#[ORM\Entity(repositoryClass: AcquisitionRepository::class)]
#[ORM\Table(name: 'acquisition')]
class Acquisition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'date_acquisition', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateAcquisition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'fournisseur_id', referencedColumnName: 'id', nullable: false)]
    private ?Fournisseur $fournisseur = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'velo_numero_serie', referencedColumnName: 'numero_serie', nullable: false, unique: true)]
    private ?Velo $velo = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateAcquisition(): ?\DateTimeImmutable
    {
        return $this->dateAcquisition;
    }

    public function setDateAcquisition(\DateTimeImmutable $dateAcquisition): static
    {
        $this->dateAcquisition = $dateAcquisition;

        return $this;
    }

    public function getFournisseur(): ?Fournisseur
    {
        return $this->fournisseur;
    }

    public function setFournisseur(Fournisseur $fournisseur): static
    {
        $this->fournisseur = $fournisseur;

        return $this;
    }

    public function getVelo(): ?Velo
    {
        return $this->velo;
    }

    public function setVelo(Velo $velo): static
    {
        $this->velo = $velo;

        return $this;
    }
}
