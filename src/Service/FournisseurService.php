<?php

namespace App\Service;

use App\Entity\Fournisseur;
use App\Exception\RegleMetierException;
use App\Repository\AcquisitionRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * VS-03 · Gérer un fournisseur.
 */
class FournisseurService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AcquisitionRepository $acquisitions,
    ) {
    }

    /**
     * Refuse la suppression d'un fournisseur lié à des acquisitions :
     * il doit rester enregistré pour tracer l'origine des vélos.
     */
    public function supprimerFournisseur(Fournisseur $fournisseur): void
    {
        $nombre = $this->acquisitions->compterParFournisseur($fournisseur);
        if ($nombre > 0) {
            throw new RegleMetierException(sprintf(
                'Suppression impossible : « %s » est lié à %d acquisition%s de vélo%s. '
                .'Il doit rester enregistré pour tracer l\'origine de ces vélos.',
                $fournisseur->getInformations(),
                $nombre,
                $nombre > 1 ? 's' : '',
                $nombre > 1 ? 's' : '',
            ));
        }

        $this->em->remove($fournisseur);
        $this->em->flush();
    }
}
