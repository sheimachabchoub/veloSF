<?php

namespace App\DataFixtures;

use App\Entity\Acquisition;
use App\Entity\Fournisseur;
use App\Entity\Station;
use App\Entity\Technicien;
use App\Entity\Utilisateur;
use App\Entity\Velo;
use App\Enum\EtatVelo;
use App\Enum\CategorieUtilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de test du Sprint 1. Mot de passe commun : velosf2026.
 */
class AppFixtures extends Fixture
{
    public const MOT_DE_PASSE = 'velosf2026';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->creerUtilisateurs($manager);
        // La clé d'un technicien est l'id de son utilisateur : il faut d'abord enregistrer les utilisateurs.
        $manager->flush();
        $this->creerTechniciens($manager);
        $this->creerStations($manager);
        $this->creerVelos($manager);
        $this->creerFournisseurs($manager);
        $manager->flush();
    }

    private function creerFournisseurs(ObjectManager $manager): void
    {
        $cycloMed = (new Fournisseur())->setInformations('CycloMed SARL — Sfax — 74 412 300');
        $ecoRide = (new Fournisseur())->setInformations('EcoRide Import — Sousse — 73 228 904');
        $manager->persist($cycloMed);
        $manager->persist($ecoRide);

        // CycloMed est lié à une acquisition : sa suppression doit être refusée.
        $acquisition = (new Acquisition())
            ->setDateAcquisition(new \DateTimeImmutable('2026-09-15'))
            ->setFournisseur($cycloMed)
            ->setVelo($this->getReference('velo_VS-1042', Velo::class));
        $manager->persist($acquisition);
    }

    private function creerVelos(ObjectManager $manager): void
    {
        $velos = [
            // [numéro de série, type, couleur, état, station]
            ['VS-1042', 'Vélo urbain', 'Bleu', EtatVelo::DISPONIBLE, 'Centre-ville'],
            ['VS-1048', 'Vélo urbain', 'Blanc', EtatVelo::DISPONIBLE, 'Centre-ville'],
            ['VS-2001', 'VTT', 'Vert', EtatVelo::A_REPARER, 'ISET Sfax'],
        ];

        foreach ($velos as [$numero, $type, $couleur, $etat, $adresseStation]) {
            $velo = (new Velo())->setNumeroSerie($numero)->setType($type)->setCouleur($couleur)->setEtat($etat);
            // Le compteur nombreVelosPresents est tenu à jour par la station.
            $this->getReference('station_'.$adresseStation, Station::class)->ajouterVelo($velo);
            $manager->persist($velo);
            $this->addReference('velo_'.$numero, $velo);
        }
    }

    private function creerTechniciens(ObjectManager $manager): void
    {
        $fiches = [
            // [référence utilisateur, identifiant, spécialité]
            ['technicien', 'TEC-01', 'Freinage'],
            ['specialiste', 'TEC-02', 'Freins et chaîne'],
            ['technicien_desactive', 'TEC-03', null],
        ];

        foreach ($fiches as [$reference, $identifiant, $specialite]) {
            $technicien = (new Technicien($this->getReference('utilisateur_'.$reference, Utilisateur::class)))
                ->setIdentifiant($identifiant)
                ->setSpecialite($specialite);
            $manager->persist($technicien);
        }
    }

    private function creerStations(ObjectManager $manager): void
    {
        foreach (['Centre-ville', 'ISET Sfax', 'Route de Tunis'] as $adresse) {
            $station = (new Station())->setAdresse($adresse);
            $manager->persist($station);
            $this->addReference('station_'.$adresse, $station);
        }
    }

    private function creerUtilisateurs(ObjectManager $manager): void
    {
        $comptes = [
            // [référence, identité, e-mail, catégorie, téléphone, adresse, actif]
            ['responsable', 'Boshra Ben Bey', 'responsable@velosf.tn', CategorieUtilisateur::RESPONSABLE, '+216 22 345 678', 'Route de Tunis km 4, Sfax', true],
            ['abonne', 'Sarra Abonnée', 'abonne@velosf.tn', CategorieUtilisateur::ABONNE, '+216 98 111 222', 'Avenue Habib Bourguiba, Sfax', true],
            ['technicien', 'Mouhib Bousnina', 'technicien@velosf.tn', CategorieUtilisateur::TECHNICIEN, '+216 55 444 333', null, true],
            ['specialiste', 'Amir Jaziri', 'specialiste@velosf.tn', CategorieUtilisateur::TECHNICIEN_SPECIALISTE, '+216 50 777 888', null, true],
            ['technicien_desactive', 'Yesine Chaabouni', 'desactive@velosf.tn', CategorieUtilisateur::TECHNICIEN, null, null, false],
        ];

        foreach ($comptes as [$reference, $identite, $email, $categorie, $telephone, $adresse, $actif]) {
            $utilisateur = (new Utilisateur())
                ->setIdentite($identite)
                ->setEmail($email)
                ->setCategorie($categorie)
                ->setTelephone($telephone)
                ->setAdresse($adresse)
                ->setActif($actif);
            $utilisateur->setMotDePasse($this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE));

            $manager->persist($utilisateur);
            $this->addReference('utilisateur_'.$reference, $utilisateur);
        }
    }
}
