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
        $end = $range->end($now)->getTimestamp();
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
