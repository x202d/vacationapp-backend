<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261005113346 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_token (id BINARY(16) NOT NULL, token_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, revoked_at DATETIME DEFAULT NULL, user_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_7BA2F5EBB3BC57DA (token_hash), INDEX IDX_7BA2F5EBA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event (id BINARY(16) NOT NULL, event_name VARCHAR(200) NOT NULL, start_date DATETIME NOT NULL, end_date DATETIME DEFAULT NULL, location VARCHAR(200) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, source_template_id BINARY(16) DEFAULT NULL, INDEX IDX_3BAE0AA739A55F18 (source_template_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event_category (id BINARY(16) NOT NULL, name VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, event_id BINARY(16) NOT NULL, source_template_id BINARY(16) DEFAULT NULL, INDEX IDX_40A0F01171F7E88B (event_id), INDEX IDX_40A0F01139A55F18 (source_template_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event_item (id BINARY(16) NOT NULL, item_type VARCHAR(40) NOT NULL, title VARCHAR(200) NOT NULL, details LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, is_required TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, is_completed TINYINT DEFAULT 0 NOT NULL, event_category_id BINARY(16) NOT NULL, source_template_id BINARY(16) DEFAULT NULL, INDEX IDX_D069B5B9CF4E62 (event_category_id), INDEX IDX_D069B539A55F18 (source_template_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event_item_status (id BINARY(16) NOT NULL, status VARCHAR(30) NOT NULL, completed_at DATETIME DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, event_item_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_5670C3539738FBF1 (event_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE template_category (id BINARY(16) NOT NULL, name VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE template_tour_type_category (template_category_id BINARY(16) NOT NULL, template_tour_type_id BINARY(16) NOT NULL, INDEX IDX_DB9A776819BF8986 (template_category_id), INDEX IDX_DB9A7768CF725547 (template_tour_type_id), PRIMARY KEY (template_category_id, template_tour_type_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE template_category_item (template_category_id BINARY(16) NOT NULL, template_item_id BINARY(16) NOT NULL, INDEX IDX_8FCB2E7E19BF8986 (template_category_id), INDEX IDX_8FCB2E7E41D72967 (template_item_id), PRIMARY KEY (template_category_id, template_item_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE template_item (id BINARY(16) NOT NULL, item_type VARCHAR(40) NOT NULL, title VARCHAR(200) NOT NULL, details LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, is_required TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE template_tour_type (id BINARY(16) NOT NULL, name VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id BINARY(16) NOT NULL, username VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, enabled TINYINT NOT NULL, two_factor_enabled TINYINT NOT NULL, two_factor_secret VARCHAR(255) DEFAULT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D649F85E0677 (username), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_token ADD CONSTRAINT FK_7BA2F5EBA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA739A55F18 FOREIGN KEY (source_template_id) REFERENCES template_tour_type (id)');
        $this->addSql('ALTER TABLE event_category ADD CONSTRAINT FK_40A0F01171F7E88B FOREIGN KEY (event_id) REFERENCES event (id)');
        $this->addSql('ALTER TABLE event_category ADD CONSTRAINT FK_40A0F01139A55F18 FOREIGN KEY (source_template_id) REFERENCES template_category (id)');
        $this->addSql('ALTER TABLE event_item ADD CONSTRAINT FK_D069B5B9CF4E62 FOREIGN KEY (event_category_id) REFERENCES event_category (id)');
        $this->addSql('ALTER TABLE event_item ADD CONSTRAINT FK_D069B539A55F18 FOREIGN KEY (source_template_id) REFERENCES template_item (id)');
        $this->addSql('ALTER TABLE event_item_status ADD CONSTRAINT FK_5670C3539738FBF1 FOREIGN KEY (event_item_id) REFERENCES event_item (id)');
        $this->addSql('ALTER TABLE template_tour_type_category ADD CONSTRAINT FK_DB9A776819BF8986 FOREIGN KEY (template_category_id) REFERENCES template_category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE template_tour_type_category ADD CONSTRAINT FK_DB9A7768CF725547 FOREIGN KEY (template_tour_type_id) REFERENCES template_tour_type (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE template_category_item ADD CONSTRAINT FK_8FCB2E7E19BF8986 FOREIGN KEY (template_category_id) REFERENCES template_category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE template_category_item ADD CONSTRAINT FK_8FCB2E7E41D72967 FOREIGN KEY (template_item_id) REFERENCES template_item (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_token DROP FOREIGN KEY FK_7BA2F5EBA76ED395');
        $this->addSql('ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA739A55F18');
        $this->addSql('ALTER TABLE event_category DROP FOREIGN KEY FK_40A0F01171F7E88B');
        $this->addSql('ALTER TABLE event_category DROP FOREIGN KEY FK_40A0F01139A55F18');
        $this->addSql('ALTER TABLE event_item DROP FOREIGN KEY FK_D069B5B9CF4E62');
        $this->addSql('ALTER TABLE event_item DROP FOREIGN KEY FK_D069B539A55F18');
        $this->addSql('ALTER TABLE event_item_status DROP FOREIGN KEY FK_5670C3539738FBF1');
        $this->addSql('ALTER TABLE template_tour_type_category DROP FOREIGN KEY FK_DB9A776819BF8986');
        $this->addSql('ALTER TABLE template_tour_type_category DROP FOREIGN KEY FK_DB9A7768CF725547');
        $this->addSql('ALTER TABLE template_category_item DROP FOREIGN KEY FK_8FCB2E7E19BF8986');
        $this->addSql('ALTER TABLE template_category_item DROP FOREIGN KEY FK_8FCB2E7E41D72967');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE event');
        $this->addSql('DROP TABLE event_category');
        $this->addSql('DROP TABLE event_item');
        $this->addSql('DROP TABLE event_item_status');
        $this->addSql('DROP TABLE template_category');
        $this->addSql('DROP TABLE template_tour_type_category');
        $this->addSql('DROP TABLE template_category_item');
        $this->addSql('DROP TABLE template_item');
        $this->addSql('DROP TABLE template_tour_type');
        $this->addSql('DROP TABLE user');
    }
}
