<?php

namespace App\Repository;

use App\Entity\Race;
use App\Entity\RaceEntrant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RaceEntrant>
 */
class RaceEntrantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RaceEntrant::class);
    }

    /**
     * @return list<RaceEntrant>
     */
    public function findByRaceOrdered(Race $race): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.race = :race')
            ->setParameter('race', $race)
            ->orderBy('e.startOrder', 'ASC')
            ->addOrderBy('e.bib', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function deleteByRace(Race $race): void
    {
        $this->createQueryBuilder('e')
            ->delete()
            ->andWhere('e.race = :race')
            ->setParameter('race', $race)
            ->getQuery()
            ->execute();
    }
}
