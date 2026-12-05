<?php

namespace App\Repository;

use App\Entity\Cup;
use App\Entity\CupStanding;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CupStanding>
 */
class CupStandingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CupStanding::class);
    }

    public function findOneByCupAndAthlete(Cup $cup, int $athleteId): ?CupStanding
    {
        return $this->findOneBy(['cup' => $cup, 'athlete' => $athleteId]);
    }

    /**
     * @return list<CupStanding>
     */
    public function findByCupOrdered(Cup $cup, int $limit = 100): array
    {
        return $this->createQueryBuilder('cs')
            ->andWhere('cs.cup = :cup')
            ->setParameter('cup', $cup)
            ->orderBy('cs.rank', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
