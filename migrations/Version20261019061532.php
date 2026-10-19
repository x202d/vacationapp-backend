<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261019061532 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE setting_definition (setting_key VARCHAR(100) NOT NULL, label VARCHAR(200) NOT NULL, description LONGTEXT DEFAULT NULL, type VARCHAR(20) NOT NULL, default_value LONGTEXT DEFAULT NULL, options JSON DEFAULT NULL, sort_order INT NOT NULL, PRIMARY KEY (setting_key)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_setting (setting_value LONGTEXT NOT NULL, user_id BINARY(16) NOT NULL, setting_key VARCHAR(100) NOT NULL, INDEX IDX_C779A692A76ED395 (user_id), INDEX IDX_C779A6925FA1E697 (setting_key), PRIMARY KEY (user_id, setting_key)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE user_setting ADD CONSTRAINT FK_C779A692A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_setting ADD CONSTRAINT FK_C779A6925FA1E697 FOREIGN KEY (setting_key) REFERENCES setting_definition (setting_key) ON DELETE CASCADE');

        $this->addSql(<<<'SQL'
            INSERT INTO setting_definition (setting_key, label, description, type, default_value, options, sort_order) VALUES
            ('reminder_days', 'Erinnerung (Tage vorher)', 'Wie viele Tage vor dem Event erinnert wird', 'int', '7', '{"min": 0, "max": 60}', 10),
            ('send_mails', 'E-Mail-Benachrichtigungen', 'Benachrichtigungen per E-Mail erhalten', 'bool', '1', NULL, 20),
            ('layout', 'Layout', 'Farbschema der Oberfläche', 'select', 'light', '{"choices": ["light", "dark"]}', 30),
            ('items_per_page', 'Einträge pro Seite', 'Anzahl der Einträge in Listen', 'int', '20', '{"min": 5, "max": 100}', 40),
            ('language', 'Systemsprache', 'In welcher Sprache soll die Seite angezeigt werden', 'select', 'german', '{"choices": ["light", "dark"]}', 50)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user_setting DROP FOREIGN KEY FK_C779A692A76ED395');
        $this->addSql('ALTER TABLE user_setting DROP FOREIGN KEY FK_C779A6925FA1E697');
        $this->addSql('DROP TABLE setting_definition');
        $this->addSql('DROP TABLE user_setting');
    }
}
