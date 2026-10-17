<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Add user_id column to event table for ownership tracking.
 *
 * This migration adds a mandatory user_id foreign key to the event table,
 * ensuring every event is owned by a user. This prevents IDOR attacks by
 * enabling proper authorization checks in controllers.
 */
final class Version20261016225700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add user_id column to event table for ownership tracking';
    }

    public function up(Schema $schema): void
    {
        // Step 1: Add user_id column as nullable first
        $this->addSql('ALTER TABLE event ADD user_id BINARY(16) DEFAULT NULL');

        // Step 2: Backfill existing events - assign them to the first user in the database
        // If no user exists, this update will not affect any rows (user_id remains NULL)
        $this->addSql('UPDATE event SET user_id = (SELECT id FROM user ORDER BY id LIMIT 1) WHERE user_id IS NULL');

        // Step 3: Change column to NOT NULL after backfilling
        $this->addSql('ALTER TABLE event CHANGE user_id user_id BINARY(16) NOT NULL');

        // Step 4: Add foreign key constraint
        $this->addSql('ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');

        // Step 5: Add index for faster queries
        $this->addSql('CREATE INDEX IDX_3BAE0AA7A76ED395 ON event (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA7A76ED395');
        $this->addSql('DROP INDEX IDX_3BAE0AA7A76ED395 ON event');
        $this->addSql('ALTER TABLE event DROP user_id');
    }
}
