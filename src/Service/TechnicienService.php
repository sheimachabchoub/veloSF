<?php

namespace App\Service;

use App\Entity\Technicien;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * VS-04 · Gérer un technicien.
 */
class TechnicienService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    /** Crée le compte utilisateur puis la fiche technicien (même transaction). */
    public function creerTechnicien(Technicien $technicien, string $motDePasseInitial): void
    {
        $utilisateur = $technicien->getUtilisateur();
        $utilisateur->setMotDePasse($this->hasher->hashPassword($utilisateur, $motDePasseInitial));
        $utilisateur->setActif(true);

        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($technicien, $utilisateur): void {
            // La clé du technicien vient de l'utilisateur : il doit exister avant.
            $em->persist($utilisateur);
            $em->flush();
            $em->persist($technicien);
            $em->flush();
        });
    }

    /** Active ou désactive le compte : un compte désactivé ne peut plus se connecter. */
    public function changerActivation(Technicien $technicien, bool $actif): void
    {
        $technicien->getUtilisateur()->setActif($actif);
        $this->em->flush();
    }
}
