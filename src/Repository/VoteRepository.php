<?php

namespace App\Repository;

use App\Entity\Vote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vote>
 */
class VoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vote::class);
    }

    public function findOneByName(string $name): ?Vote
    {
        return $this->findOneBy(['name' => trim($name)]);
    }

    public function getAnimalStatistics(): array
    {
        return $this->createQueryBuilder('v')
            ->select('v.animal AS animal')
            ->addSelect('COUNT(v.id) AS votes')
            ->addSelect('AVG(v.score) AS averageScore')
            ->groupBy('v.animal')
            ->orderBy('votes', 'DESC')
            ->addOrderBy('averageScore', 'DESC')
            ->addOrderBy('v.animal', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
