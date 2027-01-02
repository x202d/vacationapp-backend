<?php

namespace App\Service\Smarthome;

use DateTimeImmutable;

enum HistoryRange: string
{
    case Hour = '1h';

    case HalfDay = '12h';

    case Day = '24h';

    case Week = '7d';

    case Month = '30d';

    public function seconds(): int
    {
        return match ($this) {
            self::Hour => 3600,
            self::HalfDay => 12 * 3600,
            self::Day => 86400,
            self::Week => 7 * 86400,
            self::Month => 30 * 86400,
        };
    }

    /** Länge eines Zeitintervalls in Sekunden, ergibt 60 bis 288 Punkte je Verlauf. */
    public function interval(): int
    {
        return match ($this) {
            self::Hour => 60,
            self::HalfDay, self::Day => 300,
            self::Week => 3600,
            self::Month => 6 * 3600,
        };
    }

    /** Das laufende Intervall ist unvollständig und fehlt deshalb. So bleibt auch der Cache-Schlüssel stabil. */
    public function end(DateTimeImmutable $now): DateTimeImmutable
    {
        return new DateTimeImmutable('@'.intdiv($now->getTimestamp(), $this->interval()) * $this->interval());
    }
}
