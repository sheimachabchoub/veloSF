<?php

namespace App\Service;

use App\Entity\Station;
use App\Entity\Velo;
use App\Exception\RegleMetierException;
use App\Repository\AcquisitionRepository;
use App\Repository\VeloRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * VS-02 · Gérer un vélo. Toute la logique du compteur de vélos des stations
 * passe par ici (jamais dans les contrôleurs).
 */
class VeloService
{
    public const MESSAGE_DOUBLON = 'Numéro de série déjà utilisé.';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VeloRepository $velos,
        private readonly AcquisitionRepository $acquisitions,
    ) {
    }

    /** Ajout : contrôle d'unicité puis rattachement à la station (compteur +1). */
    public function ajouterVelo(Velo $velo): void
    {
        if ($this->velos->existe((string) $velo->getNumeroSerie())) {
            throw new RegleMetierException(self::MESSAGE_DOUBLON);
        }

        $velo->getStation()?->ajouterVelo($velo);
        $this->em->persist($velo);
        $this->em->flush();
    }

    /**
     * Modification : si la station a changé, le vélo est retiré de l'ancienne
     * (compteur -1) et ajouté à la nouvelle (compteur +1).
     */
    public function modifierVelo(Velo $velo, ?Station $ancienneStation): void
    {
        $nouvelleStation = $velo->getStation();
        if ($ancienneStation !== $nouvelleStation) {
            $ancienneStation?->retirerVelo($velo);
            if (null !== $nouvelleStation) {
                $nouvelleStation->ajouterVelo($velo);
            }
        }
        $this->em->flush();
    }

    /**
     * Suppression : refusée si le vélo est lié à une acquisition (traçabilité),
     * sinon le vélo est retiré de sa station (compteur -1).
     */
    public function supprimerVelo(Velo $velo): void
    {
        if ($this->acquisitions->veloEstAcquis($velo)) {
            throw new RegleMetierException(sprintf(
                'Suppression impossible : le vélo %s est lié à une acquisition. Il doit rester enregistré pour tracer son origine.',
                $velo->getNumeroSerie(),
            ));
        }

        $velo->getStation()?->retirerVelo($velo);
        $this->em->remove($velo);
        $this->em->flush();
    }
}
