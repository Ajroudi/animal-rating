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

    public function testResubmissionReplacesPreviousEntry(): void
    {
        $this->submitVote('John', 'Dog', 50);
        $this->submitVote('John', 'Cat', 80);

        $all = $this->votes->findBy(['name' => 'John']);
        $this->assertCount(1, $all);
        $this->assertSame('Cat', $all[0]->getAnimal());
        $this->assertSame(80, $all[0]->getScore());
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
