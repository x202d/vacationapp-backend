<?php

namespace App\Service\Smarthome;

use DateTimeZone;
use DateTimeImmutable;

/**
 * Berechnet den Verbrauch in kWh aus der gemessenen Leistung. Zeiten ohne Messwert zählen nicht mit.
 */
final readonly class SmarthomeEnergyProvider
{
    /** Der Server läuft in UTC, Tag und Monat beginnen aber um Mitternacht Ortszeit. */
    private const string TIMEZONE = 'Europe/Berlin';

    private const int TODAY_INTERVAL = 300;

    /** Längere Intervalle wären ungenau, wenn es nur für einen Teil davon Messwerte gibt. */
    private const int MAX_INTERVAL = 3600;

    public function __construct(
        private MetricsClient $metrics,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $endpoints Endpunkte mit der Metrik "power"
     *
     * @return list<array{endpointId: int, today: float|null, month: float|null}>
     *
     * @throws MetricsException
     */
    public function consumption(array $endpoints, DateTimeImmutable $now): array
    {
        if ([] === $endpoints) {
            return [];
        }

        $ids = array_column($endpoints, 'id');
        $today = $now->setTimezone(new DateTimeZone(self::TIMEZONE))->setTime(0, 0);
        $monthStart = $today->modify('first day of this month');
        // Nur vollständige Intervalle, so bleibt auch der Cache-Schlüssel stabil.
        $end = $now->setTimestamp(intdiv($now->getTimestamp(), self::TODAY_INTERVAL) * self::TODAY_INTERVAL);

        $todaySeries = $end > $today
            ? $this->metrics->fetchSeriesOfMany($ids, $today, $end, self::TODAY_INTERVAL)
            : [];
        $earlierSeries = $today > $monthStart
            ? $this->metrics->fetchSeriesOfMany($ids, $monthStart, $today, self::MAX_INTERVAL)
            : [];

        $result = [];

        foreach ($endpoints as $endpoint) {
            $id = $endpoint['id'];
            $todayEnergy = $this->energy($todaySeries[$id] ?? [], self::TODAY_INTERVAL, $endpoint['unit']);
            $earlierEnergy = $this->energy($earlierSeries[$id] ?? [], self::MAX_INTERVAL, $endpoint['unit']);

            $result[] = [
                'endpointId' => $id,
                'today' => $todayEnergy,
                'month' => null === $todayEnergy && null === $earlierEnergy
                    ? null
                    : round(($todayEnergy ?? 0) + ($earlierEnergy ?? 0), 6),
            ];
        }

        return $result;
    }

    /**
     * Verbrauch im selben Zeitraum wie der Verlauf. "coverage" ist der Anteil des Zeitraums mit Messwerten (0 bis 1).
     *
     * @param array<string, mixed> $endpoint
     *
     * @return array{kwh: float|null, coverage: float}
     *
     * @throws MetricsException
     */
    public function rangeConsumption(array $endpoint, HistoryRange $range, DateTimeImmutable $now): array
    {
        $interval = min($range->interval(), self::MAX_INTERVAL);
        $end = $range->end($now);
        $rows = $this->metrics->fetchSeries(
            $endpoint['id'],
            $end->modify(sprintf('-%d seconds', $range->seconds())),
            $end,
            $interval,
        );

        return [
            'kwh' => $this->energy($rows, $interval, $endpoint['unit']),
            'coverage' => round(count($rows) * $interval / $range->seconds(), 4),
        ];
    }

    /** @param list<array<string, mixed>> $rows */
    private function energy(array $rows, int $interval, ?string $unit): ?float
    {
        if ([] === $rows) {
            return null;
        }

        $kilowatts = array_sum(array_column($rows, 'avg')) / ('kW' === $unit ? 1 : 1000);

        return round($kilowatts * $interval / 3600, 6);
    }
}
