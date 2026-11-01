<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261101172210 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds new settings key: location for weather information in frontend';
    }

    public function up(Schema $schema): void
    {
        // add new entry to setting_definition
        $this->addSql("INSERT INTO `setting_definition` (`setting_key`, `label`, `description`, `type`, `default_value`, `options`, `sort_order`) VALUES ('location', 'Standort', 'Ortsname für die Wetteranzeige, z. B. “Freiburg”. Leer lassen für automatische Erkennung.', 'string', NULL, NULL, '60')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('REMOVE FROM `setting_definition` WHERE setting_key = "location"'); // remove this key from setting_definition
        $this->addSql('REMOVE FROM `user_setting` WHERE setting_key = "location"'); // remove all entries with this key from user_setting table for aall users
    }
}
