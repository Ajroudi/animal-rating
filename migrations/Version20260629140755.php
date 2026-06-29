<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260629140755 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow up to 3 animals per user: add created_at and move uniqueness from (name) to (name, animal).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__vote AS SELECT id, name, animal, score FROM vote');
        $this->addSql('DROP TABLE vote');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, animal VARCHAR(100) NOT NULL, score INTEGER NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO vote (id, name, animal, score, created_at) SELECT id, name, animal, score, CURRENT_TIMESTAMP FROM __temp__vote');
        $this->addSql('DROP TABLE __temp__vote');
        $this->addSql('CREATE UNIQUE INDEX uniq_vote_name_animal ON vote (name, animal)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__vote AS SELECT id, name, animal, score FROM vote');
        $this->addSql('DROP TABLE vote');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, animal VARCHAR(100) NOT NULL, score INTEGER NOT NULL)');
        $this->addSql('INSERT INTO vote (id, name, animal, score) SELECT id, name, animal, score FROM __temp__vote');
        $this->addSql('DROP TABLE __temp__vote');
        $this->addSql('CREATE UNIQUE INDEX uniq_vote_name ON vote (name)');
    }
}
