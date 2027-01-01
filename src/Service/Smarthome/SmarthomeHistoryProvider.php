<?php

namespace App\Service\Smarthome;

use DateTimeImmutable;

final readonly class SmarthomeHistoryProvider
{
    public function __construct(
        private MetricsClient $metrics,
    ) {
    }

    /**
     * Liefert für jedes Intervall einen Punkt. Ohne Messwert ist er leer, damit Ausfälle als Lücke sichtbar bleiben.
     *
     * @return list<array{time: string, avg: float|int|null, min: float|int|null, max: float|int|null}>
     *
     * @throws MetricsException
     */
    public function history(int $endpointId, HistoryRange $range, DateTimeImmutable $now): array
    {
        $interval = $range->interval();
        // Das laufende Intervall ist unvollständig und fehlt deshalb. So bleibt auch der Cache-Schlüssel stabil.
        $end = intdiv($now->getTimestamp(), $interval) * $interval;
        $start = $end - $range->seconds();

        $rows = [];

        foreach ($this->metrics->fetchSeries($endpointId, $this->at($start), $this->at($end), $interval) as $row) {
            $rows[new DateTimeImmutable($row['time'])->getTimestamp()] = $row;
        }

        $points = [];

        for ($time = $start; $time < $end; $time += $interval) {
            $points[] = [
                'time' => $this->at($time)->format(DATE_ATOM),
                'avg' => $rows[$time]['avg'] ?? null,
                'min' => $rows[$time]['min'] ?? null,
                'max' => $rows[$time]['max'] ?? null,
            ];
        }

        return $points;
    }

    private function at(int $timestamp): DateTimeImmutable
    {
        return new DateTimeImmutable('@'.$timestamp);
    }
}
