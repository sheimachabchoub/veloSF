<?php

namespace App\Repository;

use App\Entity\Technicien;
use App\Enum\CategorieUtilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Technicien>
 */
class TechnicienRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Technicien::class);
    }

    /**
     * Liste des techniciens, éventuellement filtrée par catégorie
     * (technicien / technicien spécialiste).
     *
     * @return list<Technicien>
     */
    public function lister(?CategorieUtilisateur $categorie = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->join('t.utilisateur', 'u')->addSelect('u')
            ->orderBy('u.identite', 'ASC');

        if (null !== $categorie) {
            $qb->andWhere('u.categorie = :categorie')->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }

    /** Propose le prochain identifiant libre (TEC-01, TEC-02, …). */
    public function prochainIdentifiant(): string
    {
        $existants = $this->createQueryBuilder('t')->select('t.identifiant')->getQuery()->getSingleColumnResult();
        $numero = 1;
        while (\in_array(sprintf('TEC-%02d', $numero), $existants, true)) {
            ++$numero;
        }

        return sprintf('TEC-%02d', $numero);
    }
}
