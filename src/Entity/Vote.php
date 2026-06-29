<?php

namespace App\Entity;

use App\Repository\VoteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VoteRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_vote_name_animal', columns: ['name', 'animal'])]
class Vote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Please enter your name.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Please enter an animal.')]
    #[Assert\Length(max: 100)]
    private ?string $animal = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Please enter a score.')]
    #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Score must be between {{ min }} and {{ max }}.')]
    private ?int $score = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = self::normalizeName($name);

        return $this;
    }

    public static function normalizeName(string $name): string
    {
        return ucwords(strtolower(trim($name)));
    }

    public static function normalizeAnimal(string $animal): string
    {
        return ucfirst(strtolower(trim($animal)));
    }

    public function getAnimal(): ?string
    {
        return $this->animal;
    }

    public function setAnimal(string $animal): static
    {
        $this->animal = self::normalizeAnimal($animal);

        return $this;
    }

    public function getScore(): ?int
    {
        return $this->score;
    }

    public function setScore(int $score): static
    {
        $this->score = $score;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function touch(): static
    {
        $this->createdAt = new \DateTimeImmutable();

        return $this;
    }
}
