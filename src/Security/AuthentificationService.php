<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Enum\CategorieUtilisateur;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Règles d'authentification (diagramme de séquence VS-05).
 */
class AuthentificationService
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    /** Compare le mot de passe saisi au hash stocké (hasher Symfony « auto »). */
    public function verifierMotDePasse(Utilisateur $utilisateur, string $motDePasseSaisi): bool
    {
        if ('' === $motDePasseSaisi || null === $utilisateur->getMotDePasse()) {
            return false;
        }

        return $this->hasher->isPasswordValid($utilisateur, $motDePasseSaisi);
    }

    /** Nom de la route de l'espace correspondant au rôle de l'utilisateur. */
    public function routeEspace(Utilisateur $utilisateur): string
    {
        return match ($utilisateur->getCategorie()) {
            CategorieUtilisateur::RESPONSABLE => 'responsable_tableau_de_bord',
            CategorieUtilisateur::TECHNICIEN, CategorieUtilisateur::TECHNICIEN_SPECIALISTE => 'technicien_accueil',
            CategorieUtilisateur::ABONNE => 'abonne_accueil',
            // Pas d'espace dédié au Sprint 1 pour les occasionnels.
            default => 'profil',
        };
    }
}
