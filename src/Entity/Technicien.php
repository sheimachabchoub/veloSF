<?php

namespace App\Entity;

use App\Enum\CategorieUtilisateur;
use App\Repository\TechnicienRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Technicien (VS-04) : relation 1-1 avec Utilisateur, la clé primaire est utilisateur_id.
 */
#[ORM\Entity(repositoryClass: TechnicienRepository::class)]
#[ORM\Table(name: 'technicien')]
#[UniqueEntity(fields: ['identifiant'], message: 'Cet identifiant est déjà attribué à un autre technicien.')]
class Technicien
{
    public const CATEGORIES = [CategorieUtilisateur::TECHNICIEN, CategorieUtilisateur::TECHNICIEN_SPECIALISTE];

    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'utilisateur_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Assert\Valid]
    private Utilisateur $utilisateur;

    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank(message: "L'identifiant est obligatoire (ex. TEC-01).")]
    #[Assert\Length(max: 30, maxMessage: "L'identifiant ne doit pas dépasser {{ limit }} caractères.")]
    #[Assert\Regex(pattern: '/^[A-Z0-9][A-Z0-9-]*$/', message: "L'identifiant ne peut contenir que des lettres majuscules, des chiffres et des tirets (ex. TEC-01).")]
    private ?string $identifiant = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80, maxMessage: 'La spécialité ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $specialite = null;

    public function __construct(?Utilisateur $utilisateur = null)
    {
        $this->utilisateur = $utilisateur ?? (new Utilisateur())->setCategorie(CategorieUtilisateur::TECHNICIEN);
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getIdentifiant(): ?string
    {
        return $this->identifiant;
    }

    public function setIdentifiant(?string $identifiant): static
    {
        $this->identifiant = null !== $identifiant ? mb_strtoupper(trim($identifiant)) : null;

        return $this;
    }

    public function getSpecialite(): ?string
    {
        return $this->specialite;
    }

    public function setSpecialite(?string $specialite): static
    {
        $specialite = null !== $specialite ? trim($specialite) : null;
        $this->specialite = '' === $specialite ? null : $specialite;

        return $this;
    }

    public function estSpecialiste(): bool
    {
        return CategorieUtilisateur::TECHNICIEN_SPECIALISTE === $this->utilisateur->getCategorie();
    }

    /** Règles VS-04 : catégorie technicien et spécialité obligatoire pour un spécialiste. */
    #[Assert\Callback]
    public function validerRegles(ExecutionContextInterface $context): void
    {
        if (!\in_array($this->utilisateur->getCategorie(), self::CATEGORIES, true)) {
            $context->buildViolation('Choisissez « Technicien » ou « Technicien spécialiste ».')
                ->atPath('utilisateur.categorie')
                ->addViolation();
        }

        if ($this->estSpecialiste() && null === $this->specialite) {
            $context->buildViolation('Un technicien spécialiste doit obligatoirement avoir une spécialité.')
                ->atPath('specialite')
                ->addViolation();
        }
    }
}
