<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Station;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

class StationValidationTest extends TestCase
{
    /** Valide une propriété (l'unicité, qui demande la base, est testée en fonctionnel). */
    private function messages(Station $station, string $propriete): array
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $messages = [];
        foreach ($validator->validateProperty($station, $propriete) as $violation) {
            $messages[] = $violation->getMessage();
        }

        return $messages;
    }

    public function testAdresseObligatoire(): void
    {
        self::assertContains("L'adresse de la station est obligatoire.", $this->messages(new Station(), 'adresse'));
    }

    public function testNombreDeVelosNegatifRefuse(): void
    {
        $station = (new Station())->setAdresse('Centre-ville')->setNombreVelosPresents(-1);

        self::assertContains('Le nombre de vélos présents ne peut pas être négatif.', $this->messages($station, 'nombreVelosPresents'));
    }

    public function testStationValide(): void
    {
        $station = (new Station())->setAdresse('Centre-ville');

        self::assertSame([], $this->messages($station, 'adresse'));
        self::assertSame([], $this->messages($station, 'nombreVelosPresents'));
    }
}
