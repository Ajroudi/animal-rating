<?php

namespace App\Service;

use App\Entity\Vote;
use App\Repository\VoteRepository;
use Doctrine\ORM\EntityManagerInterface;

class VoteManager
{
    public const MAX_ANIMALS_PER_USER = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VoteRepository $votes,
    ) {
    }

    public function submit(Vote $submitted): Vote
    {
        $existing = $this->votes->findOneByNameAndAnimal($submitted->getName(), $submitted->getAnimal());

        if (null !== $existing) {
            $existing->setScore($submitted->getScore());
            $existing->touch();
            $latest = $existing;
        } else {
            $this->em->persist($submitted);
            $latest = $submitted;
        }

        $this->em->flush();

        $this->enforceLimit($latest);

        return $latest;
    }

    private function enforceLimit(Vote $latest): void
    {
        $entries = $this->votes->findByName($latest->getName());

        if (\count($entries) <= self::MAX_ANIMALS_PER_USER) {
            return;
        }

        $others = array_filter($entries, static fn (Vote $vote): bool => $vote !== $latest);

        usort($others, static function (Vote $a, Vote $b): int {
            return [$b->getScore(), $b->getCreatedAt()->getTimestamp(), $b->getId()]
                <=> [$a->getScore(), $a->getCreatedAt()->getTimestamp(), $a->getId()];
        });

        $toRemove = \array_slice($others, self::MAX_ANIMALS_PER_USER - 1);

        if ([] === $toRemove) {
            return;
        }

        foreach ($toRemove as $vote) {
            $this->em->remove($vote);
        }

        $this->em->flush();
    }
}
