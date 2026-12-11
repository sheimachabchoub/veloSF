<?php

namespace App\Repository;

use App\Entity\Velo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Velo>
 */
class VeloRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Velo::class);
    }

    /** Diagramme de séquence « Ajouter un vélo » : existe(numeroSerie). */
    public function existe(string $numeroSerie): bool
    {
        return $this->count(['numeroSerie' => mb_strtoupper(trim($numeroSerie))]) > 0;
    }

    /** @return list<Velo> */
    public function listerAvecStation(): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.station', 's')->addSelect('s')
            ->orderBy('v.numeroSerie', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
