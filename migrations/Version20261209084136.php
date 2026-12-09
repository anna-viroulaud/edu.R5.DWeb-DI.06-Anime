<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209084136 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Un seul avis et un seul suivi par membre et par anime, suppression de review.deleted_at, tracker.updated_at avec l heure';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE review DROP deleted_at');
        $this->addSql('CREATE UNIQUE INDEX unique_review ON review (user_id, anime_id)');
        $this->addSql('ALTER TABLE tracker CHANGE updated_at updated_at DATETIME NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX unique_tracker ON tracker (user_id, anime_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX unique_review ON review');
        $this->addSql('ALTER TABLE review ADD deleted_at DATE DEFAULT NULL');
        $this->addSql('DROP INDEX unique_tracker ON tracker');
        $this->addSql('ALTER TABLE tracker CHANGE updated_at updated_at DATE NOT NULL');
    }
}
