<?php

namespace App\Repository;

use App\Entity\Race;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Race>
 */
class RaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Race::class);
    }

    public function findOneByRaceId(string $raceId): ?Race
    {
        return $this->findOneBy(['raceId' => $raceId]);
    }

    /**
     * Courses en cours (fenêtre live) ou à venir dans moins de 30 minutes.
     *
     * @return list<Race>
     */
    public function findLiveWindow(\DateTimeImmutable $now, int $preStartMinutes = 30, int $maxDurationHours = 4): array
    {
        $from = $now->modify(sprintf('-%d hours', $maxDurationHours));
        $to = $now->modify(sprintf('+%d minutes', $preStartMinutes));

        return $this->createQueryBuilder('r')
            ->andWhere('r.startTime >= :from AND r.startTime <= :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('r.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Race>
     */
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.status = :status')
            ->setParameter('status', $status)
            ->orderBy('r.startTime', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Race>
     */
    public function findUpcoming(int $limit = 10): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.startTime >= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('r.startTime', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Race>
     */
    public function findBySeason(string $season, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.event', 'e')
            ->andWhere('e.season = :season')
            ->setParameter('season', $season)
            ->orderBy('r.startTime', 'ASC');

        if (null !== $status && '' !== $status) {
            $qb->andWhere('r.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }
}
