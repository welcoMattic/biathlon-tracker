<?php

namespace App\Repository;

use App\Entity\Cup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cup>
 */
class CupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cup::class);
    }

    public function findOneByCupId(string $cupId): ?Cup
    {
        return $this->findOneBy(['cupId' => $cupId]);
    }

    /**
     * @return list<Cup>
     */
    public function findBySeason(string $season, ?int $level = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.season = :season')
            ->setParameter('season', $season)
            ->orderBy('c.gender', 'ASC')
            ->addOrderBy('c.name', 'ASC');

        if (null !== $level) {
            $qb->andWhere('c.level = :level')->setParameter('level', $level);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Cup>
     */
    public function findTotalScoreCups(string $season, int $level = 1): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.season = :season')
            ->andWhere('c.level = :level')
            ->andWhere("UPPER(c.name) LIKE '%TOTAL SCORE%'")
            ->setParameter('season', $season)
            ->setParameter('level', $level)
            ->orderBy('c.gender', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
