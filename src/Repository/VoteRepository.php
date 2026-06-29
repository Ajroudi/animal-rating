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
        return $this->findOneBy(['name' => Vote::normalizeName($name)]);
    }

    public function findOneByNameAndAnimal(string $name, string $animal): ?Vote
    {
        return $this->findOneBy([
            'name' => Vote::normalizeName($name),
            'animal' => Vote::normalizeAnimal($animal),
        ]);
    }

    public function findByName(string $name): array
    {
        return $this->findBy(['name' => Vote::normalizeName($name)]);
    }

    public function findByNameOldestFirst(string $name): array
    {
        return $this->findBy(['name' => Vote::normalizeName($name)], ['createdAt' => 'ASC', 'id' => 'ASC']);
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
