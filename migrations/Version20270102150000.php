<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds spotify_connection with the encrypted Spotify tokens of a user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE spotify_connection (refresh_token LONGTEXT NOT NULL, access_token LONGTEXT NOT NULL, access_token_expires_at DATETIME NOT NULL, user_id BINARY(16) NOT NULL, PRIMARY KEY (user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE spotify_connection ADD CONSTRAINT FK_F8FE11BA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE spotify_connection');
    }
}
