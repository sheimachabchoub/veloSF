<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Station;
use App\Entity\Velo;
use PHPUnit\Framework\TestCase;

/**
 * Mise à jour de nombreVelosPresents (VS-02).
 */
class StationNombreVelosTest extends TestCase
{
    private function velo(string $numero): Velo
    {
        return (new Velo())->setNumeroSerie($numero)->setType('Vélo urbain')->setCouleur('Bleu');
    }

    public function testUneNouvelleStationEstVide(): void
    {
        self::assertSame(0, (new Station())->getNombreVelosPresents());
    }

    public function testAjouterVeloIncrementeLeCompteurEtRattacheLeVelo(): void
    {
        $station = new Station();
        $velo = $this->velo('VS-1');

        $station->ajouterVelo($velo);

        self::assertSame(1, $station->getNombreVelosPresents());
        self::assertSame($station, $velo->getStation());
    }

    public function testAjouterDeuxFoisLeMemeVeloNeCompteQuUneFois(): void
    {
        $station = new Station();
        $velo = $this->velo('VS-1');

        $station->ajouterVelo($velo)->ajouterVelo($velo);

        self::assertSame(1, $station->getNombreVelosPresents());
    }

    public function testRetirerVeloDecrementeLeCompteur(): void
    {
        $station = new Station();
        $v1 = $this->velo('VS-1');
        $v2 = $this->velo('VS-2');
        $station->ajouterVelo($v1)->ajouterVelo($v2);

        $station->retirerVelo($v1);

        self::assertSame(1, $station->getNombreVelosPresents());
        self::assertNull($v1->getStation());
        self::assertSame($station, $v2->getStation());
    }

    public function testRetirerUnVeloAbsentNeRendPasLeCompteurNegatif(): void
    {
        $station = new Station();

        $station->retirerVelo($this->velo('VS-9'));

        self::assertSame(0, $station->getNombreVelosPresents());
    }

    public function testDeplacerUnVeloMetAJourLesDeuxStations(): void
    {
        $centre = new Station();
        $iset = new Station();
        $velo = $this->velo('VS-1');
        $centre->ajouterVelo($velo);

        // Déplacement : la nouvelle station est déjà affectée (cas du formulaire)
        $velo->setStation($iset);
        $centre->retirerVelo($velo);
        $iset->ajouterVelo($velo);

        self::assertSame(0, $centre->getNombreVelosPresents());
        self::assertSame(1, $iset->getNombreVelosPresents());
        self::assertSame($iset, $velo->getStation());
    }

    public function testMajNombreVelosRecalculeDepuisLesVelosRattaches(): void
    {
        $station = new Station();
        $station->ajouterVelo($this->velo('VS-1'));
        $station->setNombreVelosPresents(42); // valeur incohérente

        $station->majNombreVelos();

        self::assertSame(1, $station->getNombreVelosPresents());
    }
}
