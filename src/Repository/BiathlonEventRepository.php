<?php

namespace App\Repository;

use App\Entity\BiathlonEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BiathlonEvent>
 */
class BiathlonEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BiathlonEvent::class);
    }

    public function findOneByEventId(string $eventId): ?BiathlonEvent
    {
        return $this->findOneBy(['eventId' => $eventId]);
    }

    /**
     * @return list<BiathlonEvent>
     */
    public function findBySeason(string $season): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.season = :season')
            ->setParameter('season', $season)
            ->orderBy('e.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findCurrentOrNext(\DateTimeImmutable $now): ?BiathlonEvent
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.endDate >= :now')
            ->setParameter('now', $now)
            ->orderBy('e.startDate', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
