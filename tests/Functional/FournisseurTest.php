<?php

namespace App\Tests\Functional;

use App\Entity\Fournisseur;
use App\Repository\FournisseurRepository;

/**
 * VS-03 · Gérer un fournisseur.
 */
class FournisseurTest extends VeloSFWebTestCase
{
    private const CYCLOMED = 'CycloMed SARL — Sfax — 74 412 300';
    private const ECORIDE = 'EcoRide Import — Sousse — 73 228 904';

    private function fournisseur(string $informations): ?Fournisseur
    {
        $this->em()->clear();

        return static::getContainer()->get(FournisseurRepository::class)->findOneBy(['informations' => $informations]);
    }

    private function formulaireSuppression(string $informations)
    {
        $crawler = $this->client->request('GET', '/responsable/fournisseurs');

        return $crawler->filter('article.fournisseur')->reduce(
            fn ($carte) => $informations === $carte->filter('h2')->text()
        )->selectButton('Supprimer')->form();
    }

    public function testListeAvecNombreDeVelosFournis(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/fournisseurs');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'article.fournisseur');
        self::assertAnySelectorTextContains('article.fournisseur', '1 vélo fourni');
    }

    public function testRechercheFiltreLaListe(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/fournisseurs?q=sousse');

        self::assertSelectorCount(1, 'article.fournisseur');
        self::assertSelectorTextContains('article.fournisseur h2', 'EcoRide Import');
    }

    public function testRechercheSansResultat(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/fournisseurs?q=introuvable');

        self::assertSelectorCount(0, 'article.fournisseur');
        self::assertSelectorTextContains('.vide', 'Aucun fournisseur ne correspond');
    }

    public function testAjouterPuisModifierUnFournisseur(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/fournisseurs/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'fournisseur[informations]' => 'Tunisie Bikes — Tunis — 71 555 210',
        ]));
        self::assertResponseRedirects('/responsable/fournisseurs');

        $id = $this->fournisseur('Tunisie Bikes — Tunis — 71 555 210')->getId();
        $crawler = $this->client->request('GET', "/responsable/fournisseurs/$id/modifier");
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'fournisseur[informations]' => 'Tunisie Bikes — Tunis — 71 555 211',
        ]));

        self::assertResponseRedirects('/responsable/fournisseurs');
        self::assertNotNull($this->fournisseur('Tunisie Bikes — Tunis — 71 555 211'));
    }

    public function testDoublonRefuse(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/fournisseurs/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'fournisseur[informations]' => '  EcoRide Import —   Sousse — 73 228 904 ',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', 'Ce fournisseur existe déjà.');
    }

    public function testChampVideRefuse(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/fournisseurs/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['fournisseur[informations]' => '']));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', 'Les informations du fournisseur sont obligatoires.');
    }

    /** Scénario : suppression d'un fournisseur lié à des acquisitions → refusée avec explication. */
    public function testSuppressionFournisseurAvecAcquisitionsRefusee(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->submit($this->formulaireSuppression(self::CYCLOMED));

        self::assertResponseRedirects('/responsable/fournisseurs');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'Suppression impossible');
        self::assertSelectorTextContains('.alerte--erreur', '1 acquisition');
        self::assertNotNull($this->fournisseur(self::CYCLOMED));
    }

    public function testSuppressionFournisseurSansAcquisition(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->submit($this->formulaireSuppression(self::ECORIDE));

        self::assertResponseRedirects('/responsable/fournisseurs');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--succes', 'a été supprimé');
        self::assertNull($this->fournisseur(self::ECORIDE));
    }

    public function testSuppressionVeloAcquisRefusee(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/velos');
        $crawler = $this->client->getCrawler();
        $formulaire = $crawler->filter('article.velo')->reduce(
            fn ($carte) => 'VS-1042' === $carte->filter('.numero-serie')->text()
        )->selectButton('Supprimer')->form();
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/responsable/velos');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--erreur', 'lié à une acquisition');
        self::assertNotNull($this->em()->find(\App\Entity\Velo::class, 'VS-1042'));
    }

    public function testAbonneSurLesFournisseursRecoitUne403(): void
    {
        $this->connecter('abonne@velosf.tn');
        $this->client->request('GET', '/responsable/fournisseurs');

        self::assertResponseStatusCodeSame(403);
    }
}
