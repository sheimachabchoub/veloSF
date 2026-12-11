<?php

namespace App\Repository;

use App\Entity\Acquisition;
use App\Entity\Fournisseur;
use App\Entity\Velo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Acquisition>
 */
class AcquisitionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Acquisition::class);
    }

    public function compterParFournisseur(Fournisseur $fournisseur): int
    {
        return $this->count(['fournisseur' => $fournisseur]);
    }

    public function veloEstAcquis(Velo $velo): bool
    {
        return $this->count(['velo' => $velo]) > 0;
    }
}
