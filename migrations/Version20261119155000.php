<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119155000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an optional additional PDF and title to hiking programs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE hiking_program ADD additional_pdf_name VARCHAR(255) DEFAULT NULL, ADD additional_pdf_size INT DEFAULT NULL, ADD additional_title VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE hiking_program DROP additional_pdf_name, DROP additional_pdf_size, DROP additional_title');
    }
}
