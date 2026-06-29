<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260629140553 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a unique index on vote.name so each person can only have one entry.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__vote AS SELECT id, name, animal, score FROM vote');
        $this->addSql('DROP TABLE vote');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, animal VARCHAR(100) NOT NULL, score INTEGER NOT NULL)');
        $this->addSql('INSERT INTO vote (id, name, animal, score) SELECT id, name, animal, score FROM __temp__vote');
        $this->addSql('DROP TABLE __temp__vote');
        $this->addSql('CREATE UNIQUE INDEX uniq_vote_name ON vote (name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__vote AS SELECT id, name, animal, score FROM vote');
        $this->addSql('DROP TABLE vote');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, animal VARCHAR(100) NOT NULL, score INTEGER NOT NULL)');
        $this->addSql('INSERT INTO vote (id, name, animal, score) SELECT id, name, animal, score FROM __temp__vote');
        $this->addSql('DROP TABLE __temp__vote');
    }
}
