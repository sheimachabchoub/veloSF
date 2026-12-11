<?php

namespace App\Repository;

use App\Entity\Acquisition;
use App\Entity\Fournisseur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Fournisseur>
 */
class FournisseurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fournisseur::class);
    }

    /**
     * Recherche (insensible à la casse) dans les informations, avec le nombre de vélos fournis.
     *
     * @return list<array{fournisseur: Fournisseur, nbAcquisitions: int}>
     */
    public function rechercher(?string $terme): array
    {
        $qb = $this->createQueryBuilder('f')
            ->select('f AS fournisseur', 'COUNT(a.id) AS nbAcquisitions')
            ->leftJoin(Acquisition::class, 'a', 'WITH', 'a.fournisseur = f')
            ->groupBy('f.id')
            ->orderBy('f.informations', 'ASC');

        $terme = trim((string) $terme);
        if ('' !== $terme) {
            $qb->andWhere('LOWER(f.informations) LIKE :terme')
                ->setParameter('terme', '%'.addcslashes(mb_strtolower($terme), '%_\\').'%');
        }

        return array_map(
            static fn (array $ligne) => ['fournisseur' => $ligne['fournisseur'], 'nbAcquisitions' => (int) $ligne['nbAcquisitions']],
            $qb->getQuery()->getResult(),
        );
    }
}
