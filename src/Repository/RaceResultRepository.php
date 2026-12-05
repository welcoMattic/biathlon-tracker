<?php

namespace App\Repository;

use App\Entity\Race;
use App\Entity\RaceResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RaceResult>
 */
class RaceResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RaceResult::class);
    }

    public function findByRaceOrdered(Race $race): array
    {
        return $this->createQueryBuilder('rr')
            ->andWhere('rr.race = :race')
            ->setParameter('race', $race)
            ->orderBy('rr.rank', 'ASC')
            ->addOrderBy('rr.resultTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByRaceAndAthlete(Race $race, int $athleteId): ?RaceResult
    {
        return $this->findOneBy(['race' => $race, 'athlete' => $athleteId]);
    }

    /**
     * Derniers résultats d'un athlète.
     *
     * @return list<RaceResult>
     */
    public function findRecentByAthlete(int $athleteId, int $limit = 10): array
    {
        return $this->createQueryBuilder('rr')
            ->join('rr.race', 'r')
            ->andWhere('rr.athlete = :athlete')
            ->setParameter('athlete', $athleteId)
            ->orderBy('r.startTime', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
