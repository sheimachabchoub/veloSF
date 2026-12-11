<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Utilisateur;
use App\Enum\CategorieUtilisateur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UtilisateurTest extends TestCase
{
    public static function categoriesEtRoles(): iterable
    {
        yield 'responsable' => [CategorieUtilisateur::RESPONSABLE, 'ROLE_RESPONSABLE'];
        yield 'technicien' => [CategorieUtilisateur::TECHNICIEN, 'ROLE_TECHNICIEN'];
        yield 'technicien spécialiste' => [CategorieUtilisateur::TECHNICIEN_SPECIALISTE, 'ROLE_TECHNICIEN_SPECIALISTE'];
        yield 'abonné' => [CategorieUtilisateur::ABONNE, 'ROLE_ABONNE'];
    }

    #[DataProvider('categoriesEtRoles')]
    public function testGetRolesEstCalculeDepuisLaCategorie(CategorieUtilisateur $categorie, string $roleAttendu): void
    {
        $utilisateur = (new Utilisateur())->setCategorie($categorie);

        self::assertSame(['ROLE_USER', $roleAttendu], $utilisateur->getRoles());
    }

    public function testUnResponsableNAPasLeRoleTechnicien(): void
    {
        $utilisateur = (new Utilisateur())->setCategorie(CategorieUtilisateur::RESPONSABLE);

        self::assertNotContains('ROLE_TECHNICIEN', $utilisateur->getRoles());
        self::assertNotContains('ROLE_ABONNE', $utilisateur->getRoles());
    }

    public function testEmailNormaliseEnMinusculesEtIdentifiant(): void
    {
        $utilisateur = (new Utilisateur())->setEmail('  Responsable@VeloSF.tn ');

        self::assertSame('responsable@velosf.tn', $utilisateur->getEmail());
        self::assertSame('responsable@velosf.tn', $utilisateur->getUserIdentifier());
    }

    public function testUnNouveauCompteEstActifParDefaut(): void
    {
        self::assertTrue((new Utilisateur())->isActif());
    }

    public function testInitiales(): void
    {
        self::assertSame('BB', (new Utilisateur())->setIdentite('Boshra Ben Bey')->getInitiales());
    }
}
