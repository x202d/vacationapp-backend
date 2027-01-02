<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds new settings key: electricity_price for the cost of smart plugs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO setting_definition (setting_key, label, description, type, default_value, options, sort_order) VALUES ('electricity_price', 'Strompreis (Cent pro kWh)', 'Für die Stromkosten der Steckdosen, z. B. 32,5. Leer lassen, um nur den Verbrauch in kWh anzuzeigen.', 'decimal', NULL, '{\"min\": 0, \"max\": 1000}', 70)");
    }

    public function down(Schema $schema): void
    {
        // Gespeicherte Werte der Benutzer löscht der Fremdschlüssel mit.
        $this->addSql("DELETE FROM setting_definition WHERE setting_key = 'electricity_price'");
    }
}
