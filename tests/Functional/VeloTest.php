<?php

namespace App\Tests\Functional;

use App\Entity\Station;
use App\Entity\Velo;
use App\Repository\StationRepository;

/**
 * VS-02 · Gérer un vélo.
 */
class VeloTest extends VeloSFWebTestCase
{
    private function nombreVelos(string $adresse): int
    {
        $this->em()->clear();

        return static::getContainer()->get(StationRepository::class)
            ->findOneBy(['adresse' => $adresse])->getNombreVelosPresents();
    }

    private function idStation(string $adresse): int
    {
        return static::getContainer()->get(StationRepository::class)->findOneBy(['adresse' => $adresse])->getId();
    }

    public function testListeDesVelos(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/velos');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, 'article.velo');
        self::assertAnySelectorTextContains('.numero-serie', 'VS-2001');
    }

    public function testAjouterUnVeloIncrementeLaStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        self::assertSame(0, $this->nombreVelos('Route de Tunis'));

        $crawler = $this->client->request('GET', '/responsable/velos/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'velo[numeroSerie]' => 'vs-3000',
            'velo[type]' => 'Vélo électrique',
            'velo[couleur]' => 'Rouge',
            'velo[etat]' => 'DISPONIBLE',
            'velo[station]' => (string) $this->idStation('Route de Tunis'),
        ]));

        self::assertResponseRedirects('/responsable/velos');
        self::assertNotNull($this->em()->find(Velo::class, 'VS-3000'));
        self::assertSame(1, $this->nombreVelos('Route de Tunis'));
    }

    /** Scénario : vélo avec un numéro de série existant → non créé, message d'erreur. */
    public function testNumeroDeSerieExistantRefuse(): void
    {
        $this->connecter('responsable@velosf.tn');
        $avant = $this->nombreVelos('ISET Sfax');

        $crawler = $this->client->request('GET', '/responsable/velos/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'velo[numeroSerie]' => 'VS-1042',
            'velo[type]' => 'VTT',
            'velo[couleur]' => 'Noir',
            'velo[etat]' => 'DISPONIBLE',
            'velo[station]' => (string) $this->idStation('ISET Sfax'),
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', 'Numéro de série déjà utilisé');
        // Le vélo existant n'a pas été modifié, la station n'a pas bougé.
        $this->em()->clear();
        self::assertSame('Bleu', $this->em()->find(Velo::class, 'VS-1042')->getCouleur());
        self::assertSame($avant, $this->nombreVelos('ISET Sfax'));
    }

    public function testChampsObligatoires(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/velos/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'velo[numeroSerie]' => '',
            'velo[type]' => '',
            'velo[couleur]' => '',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le numéro de série est obligatoire.');
        self::assertSelectorTextContains('body', 'Le type est obligatoire.');
        self::assertSelectorTextContains('body', 'La couleur est obligatoire.');
    }

    public function testDeplacerUnVeloMetAJourLesDeuxStations(): void
    {
        $this->connecter('responsable@velosf.tn');
        self::assertSame(2, $this->nombreVelos('Centre-ville'));
        self::assertSame(1, $this->nombreVelos('ISET Sfax'));

        $crawler = $this->client->request('GET', '/responsable/velos/VS-1042/modifier');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'velo[station]' => (string) $this->idStation('ISET Sfax'),
        ]));

        self::assertResponseRedirects('/responsable/velos');
        self::assertSame(1, $this->nombreVelos('Centre-ville'));
        self::assertSame(2, $this->nombreVelos('ISET Sfax'));
    }

    public function testRetirerUnVeloDeSaStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/velos/VS-2001/modifier');
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['velo[station]' => '']));

        self::assertResponseRedirects('/responsable/velos');
        self::assertSame(0, $this->nombreVelos('ISET Sfax'));
        self::assertNull($this->em()->find(Velo::class, 'VS-2001')->getStation());
    }

    public function testSupprimerUnVeloDecrementeLaStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/velos');
        $formulaire = $crawler->filter('article.velo')->reduce(
            fn ($carte) => 'VS-1048' === $carte->filter('.numero-serie')->text()
        )->selectButton('Supprimer')->form();
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/responsable/velos');
        self::assertNull($this->em()->find(Velo::class, 'VS-1048'));
        self::assertSame(1, $this->nombreVelos('Centre-ville'));
    }

    public function testSupprimerUneStationDetacheSesVelos(): void
    {
        $this->connecter('responsable@velosf.tn');
        $id = $this->idStation('Centre-ville');
        $crawler = $this->client->request('GET', '/responsable/stations');
        $this->client->submit($crawler->filter("form[action='/responsable/stations/$id/supprimer']")->form());

        self::assertResponseRedirects('/responsable/stations');
        $this->em()->clear();
        self::assertNull($this->em()->find(Station::class, $id));
        self::assertNull($this->em()->find(Velo::class, 'VS-1042')->getStation());
    }
}
