<?php

namespace App\Entity;

use App\Enum\CategorieUtilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\Table(name: 'utilisateur')]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom et prénom est obligatoire.')]
    #[Assert\Length(max: 150, maxMessage: 'Le nom ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $identite = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
    #[Assert\Email(message: "L'adresse e-mail « {{ value }} » n'est pas valide.")]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /** Mot de passe haché (jamais en clair). */
    #[ORM\Column(name: 'mot_de_passe', length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20, maxMessage: 'Le téléphone ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^\+?[0-9 ]{8,20}$/', message: 'Le téléphone doit contenir au moins 8 chiffres (ex. +216 22 345 678).')]
    private ?string $telephone = null;

    #[ORM\Column(length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: "L'adresse ne doit pas dépasser {{ limit }} caractères.")]
    private ?string $adresse = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $actif = true;

    #[ORM\Column(type: Types::ENUM, enumType: CategorieUtilisateur::class)]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?CategorieUtilisateur $categorie = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdentite(): ?string
    {
        return $this->identite;
    }

    public function setIdentite(?string $identite): static
    {
        $this->identite = null !== $identite ? trim($identite) : null;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = null !== $email ? mb_strtolower(trim($email)) : null;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * Rôle calculé à partir de la catégorie.
     * ROLE_TECHNICIEN_SPECIALISTE hérite de ROLE_TECHNICIEN (role_hierarchy).
     */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        if (null !== $this->categorie) {
            $roles[] = $this->categorie->role();
        }

        return array_values(array_unique($roles));
    }

    public function getPassword(): ?string
    {
        return $this->motDePasse;
    }

    public function getMotDePasse(): ?string
    {
        return $this->motDePasse;
    }

    /** Reçoit un mot de passe DÉJÀ haché. */
    public function setMotDePasse(string $motDePasseHache): static
    {
        $this->motDePasse = $motDePasseHache;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $telephone = null !== $telephone ? trim($telephone) : null;
        $this->telephone = '' === $telephone ? null : $telephone;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $adresse = null !== $adresse ? trim($adresse) : null;
        $this->adresse = '' === $adresse ? null : $adresse;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getCategorie(): ?CategorieUtilisateur
    {
        return $this->categorie;
    }

    public function setCategorie(CategorieUtilisateur $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    /** Initiales affichées dans l'avatar de l'en-tête. */
    public function getInitiales(): string
    {
        $mots = preg_split('/\s+/', trim((string) $this->identite)) ?: [];
        $initiales = '';
        foreach (array_slice($mots, 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return '' !== $initiales ? $initiales : '?';
    }

    /**
     * Comparé à chaque requête avec l'utilisateur rechargé depuis la base :
     * si le compte a été désactivé (ou son mot de passe, e-mail ou rôle changé),
     * la session en cours est fermée.
     */
    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self
            && $user->getId() === $this->id
            && $user->getUserIdentifier() === $this->getUserIdentifier()
            && $user->getPassword() === $this->motDePasse
            && $user->getCategorie() === $this->categorie
            && $user->isActif()
            && $this->actif;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function __toString(): string
    {
        return (string) $this->identite;
    }
}
