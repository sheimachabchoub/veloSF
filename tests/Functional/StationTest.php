<?php

namespace App\Tests\Functional;

use App\Entity\Station;
use App\Repository\StationRepository;

/**
 * VS-01 · Gérer une station.
 */
class StationTest extends VeloSFWebTestCase
{
    private function station(string $adresse): ?Station
    {
        return static::getContainer()->get(StationRepository::class)->findOneBy(['adresse' => $adresse]);
    }

    public function testListeAfficheLesStationsEtLeurNombreDeVelos(): void
    {
        $this->connecter('responsable@velosf.tn');
        $this->client->request('GET', '/responsable/stations');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, 'article.station');
        self::assertAnySelectorTextContains('article.station h2', 'ISET Sfax');
        self::assertSelectorExists('article.station .nombre-velos');
    }

    public function testAjouterUneStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/stations/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'station[adresse]' => 'Sakiet Ezzit',
        ]));

        self::assertResponseRedirects('/responsable/stations');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--succes', 'Sakiet Ezzit');

        $station = $this->station('Sakiet Ezzit');
        self::assertNotNull($station);
        self::assertSame(0, $station->getNombreVelosPresents());
    }

    /** Scénario : station avec champs vides → enregistrement refusé. */
    public function testStationAvecChampsVidesRefusee(): void
    {
        $this->connecter('responsable@velosf.tn');
        $avant = static::getContainer()->get(StationRepository::class)->count([]);

        $crawler = $this->client->request('GET', '/responsable/stations/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'station[adresse]' => '   ',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', "L'adresse de la station est obligatoire.");
        self::assertSame($avant, static::getContainer()->get(StationRepository::class)->count([]));
    }

    public function testAdresseEnDoubleRefusee(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/stations/ajouter');
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'station[adresse]' => 'ISET Sfax',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreurs', 'Une station existe déjà à cette adresse.');
    }

    public function testModifierUneStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        $id = $this->station('Route de Tunis')->getId();

        $crawler = $this->client->request('GET', "/responsable/stations/$id/modifier");
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'station[adresse]' => 'Route de Tunis km 4',
        ]));

        self::assertResponseRedirects('/responsable/stations');
        $this->em()->clear();
        self::assertSame('Route de Tunis km 4', $this->em()->find(Station::class, $id)->getAdresse());
    }

    public function testSupprimerUneStation(): void
    {
        $this->connecter('responsable@velosf.tn');
        $crawler = $this->client->request('GET', '/responsable/stations');
        $formulaire = $crawler->filter('article.station')->reduce(
            fn ($carte) => str_contains($carte->filter('h2')->text(), 'Route de Tunis')
        )->selectButton('Supprimer')->form();
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/responsable/stations');
        self::assertNull($this->station('Route de Tunis'));
    }

    public function testSuppressionSansJetonCsrfRefusee(): void
    {
        $this->connecter('responsable@velosf.tn');
        $id = $this->station('ISET Sfax')->getId();
        $this->client->request('POST', "/responsable/stations/$id/supprimer", ['_token' => 'faux']);

        self::assertResponseRedirects('/responsable/stations');
        self::assertNotNull($this->station('ISET Sfax'));
    }

    /** Scénario VS-05 : un technicien qui ouvre /responsable/stations reçoit une 403. */
    public function testTechnicienSurLesStationsRecoitUne403(): void
    {
        $this->connecter('technicien@velosf.tn');
        $this->client->request('GET', '/responsable/stations');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLaContrainteCheckRefuseUnNombreNegatifEnBase(): void
    {
        $this->expectException(\Doctrine\DBAL\Exception\DriverException::class);

        $this->em()->getConnection()->executeStatement(
            "UPDATE station SET nombre_velos_presents = -1 WHERE adresse = 'ISET Sfax'"
        );
    }
}
