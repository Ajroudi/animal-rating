<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class VoteControllerTest extends WebTestCase
{
    public function testSubmitVote(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');

        $form = $crawler->selectButton('Submit')->form([
            'vote[name]' => 'Adam',
            'vote[animal]' => 'Cat',
            'vote[score]' => 80,
        ]);

        $client->submit($form);

        $this->assertResponseRedirects('/');
    }

    public function testSubmitVoteWithInvalidData(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');

        $form = $crawler->selectButton('Submit')->form([
            'vote[name]' => '', // invalid
            'vote[animal]' => 'Dog',
            'vote[score]' => 80,
        ]);

        $client->submit($form);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testReplaceExistingVote(): void
    {
        $client = static::createClient();

        // First vote
        $crawler = $client->request('GET', '/');

        $form = $crawler->selectButton('Submit')->form([
            'vote[name]' => 'John',
            'vote[animal]' => 'Dog',
            'vote[score]' => 50,
        ]);

        $client->submit($form);

        // Second vote (should replace)
        $crawler = $client->request('GET', '/');

        $form = $crawler->selectButton('Submit')->form([
            'vote[name]' => 'John',
            'vote[animal]' => 'Cat',
            'vote[score]' => 80,
        ]);

        $client->submit($form);

        $this->assertResponseRedirects('/');
    }

    public function testAdminPageLoads(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table');
    }
}