<?php

namespace App\Repository;

use App\Entity\Athlete;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Athlete>
 */
class AthleteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Athlete::class);
    }

    public function findOneByIbuId(string $ibuId): ?Athlete
    {
        return $this->findOneBy(['ibuId' => $ibuId]);
    }

    public function findOrCreate(string $ibuId): Athlete
    {
        return $this->findOneByIbuId($ibuId) ?? new Athlete();
    }

    /**
     * @return list<Athlete>
     */
    public function search(?string $gender = null, ?string $query = null, int $limit = 200): array
    {
        $qb = $this->createQueryBuilder('a')
            ->andWhere('a.active = true')
            ->orderBy('a.familyName', 'ASC')
            ->addOrderBy('a.givenName', 'ASC')
            ->setMaxResults($limit);

        if (null !== $gender && '' !== $gender) {
            $qb->andWhere('a.gender = :gender')->setParameter('gender', $gender);
        }

        if (null !== $query && '' !== trim($query)) {
            $qb->andWhere('UPPER(a.familyName) LIKE :q OR UPPER(a.givenName) LIKE :q')
                ->setParameter('q', '%'.strtoupper(trim($query)).'%');
        }

        return $qb->getQuery()->getResult();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.active = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
