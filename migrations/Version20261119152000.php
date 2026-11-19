<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119152000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an optional subtitle to hiking programs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE hiking_program ADD subtitle VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE hiking_program DROP subtitle');
    }
}
