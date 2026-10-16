<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261015234814 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE event_item_responsible (event_item_id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, INDEX IDX_519E9E169738FBF1 (event_item_id), INDEX IDX_519E9E16A76ED395 (user_id), PRIMARY KEY (event_item_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE event_item_responsible ADD CONSTRAINT FK_519E9E169738FBF1 FOREIGN KEY (event_item_id) REFERENCES event_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_item_responsible ADD CONSTRAINT FK_519E9E16A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user ADD first_name VARCHAR(100) DEFAULT NULL, ADD last_name VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE event_item_responsible DROP FOREIGN KEY FK_519E9E169738FBF1');
        $this->addSql('ALTER TABLE event_item_responsible DROP FOREIGN KEY FK_519E9E16A76ED395');
        $this->addSql('DROP TABLE event_item_responsible');
        $this->addSql('ALTER TABLE user DROP first_name, DROP last_name');
    }
}
