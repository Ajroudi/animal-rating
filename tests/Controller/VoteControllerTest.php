<?php

namespace App\Tests\Controller;

use App\Repository\VoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class VoteControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private VoteRepository $votes;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->votes = $container->get(VoteRepository::class);

        $tool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
    }

    private function submitVote(string $name, string $animal, int|string $score): void
    {
        $crawler = $this->client->request('GET', '/');
        $form = $crawler->selectButton('Submit')->form([
            'vote[name]' => $name,
            'vote[animal]' => $animal,
            'vote[score]' => $score,
        ]);
        $this->client->submit($form);
    }

    public function testSubmitValidVoteIsPersisted(): void
    {
        $this->submitVote('Adam', 'Cat', 80);

        $this->assertResponseRedirects('/');

        $vote = $this->votes->findOneByName('Adam');
        $this->assertNotNull($vote);
        $this->assertSame('Cat', $vote->getAnimal());
        $this->assertSame(80, $vote->getScore());
    }

    public function testAnimalNameIsNormalised(): void
    {
        $this->submitVote('Eve', 'cAt', 50);

        $this->assertSame('Cat', $this->votes->findOneByName('Eve')->getAnimal());
    }

    public function testUserNameIsCaseInsensitive(): void
    {
        $this->submitVote('akrem', 'Dog', 50);
        $this->submitVote('Akrem', 'Cat', 60);
        $this->submitVote('AKREM', 'Goat', 70);
        $this->submitVote('akREM', 'Fish', 80);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('akrem')
        );

        $this->assertCount(3, $animals, 'Different letter cases must count as the same user.');
    }

    public function testResubmittingSameAnimalUpdatesScore(): void
    {
        $this->submitVote('John', 'Cat', 50);
        $this->submitVote('John', 'Cat', 80);

        $all = $this->votes->findBy(['name' => 'John']);
        $this->assertCount(1, $all);
        $this->assertSame('Cat', $all[0]->getAnimal());
        $this->assertSame(80, $all[0]->getScore());
    }

    public function testUserKeepsUpToThreeAnimals(): void
    {
        $this->submitVote('Lea', 'Cat', 10);
        $this->submitVote('Lea', 'Dog', 20);
        $this->submitVote('Lea', 'Fish', 30);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Lea')
        );
        sort($animals);
        $this->assertSame(['Cat', 'Dog', 'Fish'], $animals);
    }

    public function testAdamScenarioRemovesBird(): void
    {
        $this->submitVote('Adam', 'Cat', 80);
        $this->submitVote('Adam', 'Dog', 90);
        $this->submitVote('Adam', 'Bird', 70);
        $this->submitVote('Adam', 'Horse', 60);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Adam')
        );
        sort($animals);

        $this->assertSame(['Cat', 'Dog', 'Horse'], $animals);
        $this->assertNotContains('Bird', $animals);
    }

    public function testAdamLionAlwaysKeptAfterMultipleSubmissions(): void
    {
        $this->submitVote('Adam', 'Cat', 90);
        $this->submitVote('Adam', 'Dog', 85);
        $this->submitVote('Adam', 'Bird', 80);
        $this->submitVote('Adam', 'Fish', 5);
        $this->submitVote('Adam', 'Lion', 95);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Adam')
        );
        sort($animals);

        $this->assertCount(3, $animals);
        $this->assertContains('Lion', $animals, 'The last submitted animal must always be kept.');
        $this->assertSame(['Cat', 'Dog', 'Lion'], $animals);
    }

    public function testLastSubmittedKeptEvenWithLowestScore(): void
    {
        $this->submitVote('Zoe', 'Cat', 90);
        $this->submitVote('Zoe', 'Dog', 85);
        $this->submitVote('Zoe', 'Bird', 80);
        $this->submitVote('Zoe', 'Mouse', 1);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Zoe')
        );
        sort($animals);

        $this->assertSame(['Cat', 'Dog', 'Mouse'], $animals);
        $this->assertContains('Mouse', $animals, 'The latest entry stays even with the lowest score.');
    }

    public function testEvictionKeepsLatestAndTwoHighestScores(): void
    {
        $this->submitVote('Lea', 'Cat', 90);
        $this->submitVote('Lea', 'Dog', 80);
        $this->submitVote('Lea', 'Fish', 70);
        $this->submitVote('Lea', 'Bird', 10);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Lea')
        );
        sort($animals);

        $this->assertCount(3, $animals);
        $this->assertContains('Bird', $animals, 'The latest submission must always be kept, even with a low score.');
        $this->assertContains('Cat', $animals, 'The highest score must be kept.');
        $this->assertContains('Dog', $animals, 'The second highest score must be kept.');
        $this->assertNotContains('Fish', $animals, 'The lowest-scoring non-latest animal must be evicted.');
    }

    public function testRepeatedEvictionAlwaysKeepsTwoHighestPlusLatest(): void
    {
        $this->submitVote('Tom', 'Cat', 50);
        $this->submitVote('Tom', 'Dog', 40);
        $this->submitVote('Tom', 'Fish', 30);
        $this->submitVote('Tom', 'Bird', 20);
        $this->submitVote('Tom', 'Rat', 10);

        $animals = array_map(
            static fn ($v) => $v->getAnimal(),
            $this->votes->findByName('Tom')
        );
        sort($animals);

        $this->assertSame(['Cat', 'Dog', 'Rat'], $animals);
    }

    public function testInvalidNameIsNotSavedAndErrorIsShown(): void
    {
        $this->submitVote('', 'Dog', 80);

        $this->assertResponseStatusCodeSame(422);
        $this->assertCount(0, $this->votes->findAll());
        $this->assertSelectorExists('form');
    }

    public function testScoreOutOfRangeIsNotSaved(): void
    {
        $this->submitVote('Max', 'Dog', 150);

        $this->assertResponseStatusCodeSame(422);
        $this->assertCount(0, $this->votes->findAll());
        $this->assertSelectorTextContains('#vote_score_error1', 'between 0 and 100');
    }

    public function testAdminRanksAnimalsByPopularity(): void
    {
        $this->submitVote('A', 'Cat', 100);
        $this->submitVote('B', 'Cat', 50);
        $this->submitVote('C', 'Dog', 80);

        $crawler = $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        $rows = $crawler->filter('table tbody tr');
        $this->assertGreaterThanOrEqual(2, $rows->count());
        $this->assertStringContainsString('Cat', $rows->eq(0)->text());
        $this->assertStringContainsString('Dog', $rows->eq(1)->text());
    }

    public function testAdminSortsByVotesThenAverageScore(): void
    {
        $this->submitVote('A', 'Cat', 50);
        $this->submitVote('B', 'Cat', 50);
        $this->submitVote('C', 'Dog', 90);
        $this->submitVote('D', 'Dog', 90);
        $this->submitVote('E', 'Fish', 100);

        $crawler = $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        $rows = $crawler->filter('table tbody tr');
        $names = $rows->each(static function ($row) {
            $heading = $row->filter('th[scope="row"]');

            return trim($heading->count() ? $heading->text() : $row->filter('td')->first()->text());
        });

        $this->assertSame(['Dog', 'Cat', 'Fish'], $names);
    }
}
