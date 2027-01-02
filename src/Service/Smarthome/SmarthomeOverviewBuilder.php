<?php

namespace App\Service\Smarthome;

use DateTimeImmutable;

/**
 * @phpstan-type Value array{endpointId: int, value: float|null, unit: string|null, measuredAt: string|null, sourceUpdatedAt: string|null, error: string|null}
 * @phpstan-type Device array<string, mixed>
 */
final class SmarthomeOverviewBuilder
{
    /** Metrik in SmarthomeMetrics => Feldname in der Antwort */
    private const array TEMPERATURE_FIELDS = [
        'temperature' => 'current',
        'setpoint_temperature' => 'setpoint',
    ];

    private const array PLUG_FIELDS = [
        'power' => 'power',
        'voltage' => 'voltage',
        'current' => 'current',
    ];

    /** So lange darf die letzte Abfrage durch den Poller zurückliegen. */
    private const string MAX_POLL_AGE = '-10 minutes';

    /** So lange darf ein Gerät ioBroker keinen Wert gemeldet haben. */
    private const string MAX_SOURCE_AGE = '-3 hours';

    /**
     * @param list<array<string, mixed>> $endpoints
     * @param list<array<string, mixed>> $latest
     *
     * @return array{temperatures: list<Device>, plugs: list<Device>}
     */
    public function build(array $endpoints, array $latest, DateTimeImmutable $now): array
    {
        $endpoints = array_values(array_filter($endpoints, static fn (array $e): bool => true === $e['enabled']));
        $measurements = array_column($latest, null, 'endpointId');

        return [
            'temperatures' => $this->group($endpoints, $measurements, self::TEMPERATURE_FIELDS, $now),
            'plugs' => $this->group($endpoints, $measurements, self::PLUG_FIELDS, $now),
        ];
    }

    /**
     * Nur Endpunkte, die auch die Übersicht zeigt, dürfen abgefragt werden.
     *
     * @param list<array<string, mixed>> $endpoints
     *
     * @return array<string, mixed>|null
     */
    public function findVisible(array $endpoints, int $endpointId): ?array
    {
        return array_find($endpoints, static fn (array $e): bool => $e['id'] === $endpointId
            && true === $e['enabled']
            && isset((self::TEMPERATURE_FIELDS + self::PLUG_FIELDS)[$e['metric']]));
    }

    /**
     * @param list<array<string, mixed>> $endpoints
     *
     * @return list<array<string, mixed>>
     */
    public function powerEndpoints(array $endpoints): array
    {
        return array_values(array_filter(
            $endpoints,
            static fn (array $e): bool => true === $e['enabled'] && 'power' === $e['metric'],
        ));
    }

    /**
     * @param list<array<string, mixed>>       $endpoints
     * @param array<int, array<string, mixed>> $measurements
     * @param array<string, string>            $fields
     *
     * @return list<Device>
     */
    private function group(array $endpoints, array $measurements, array $fields, DateTimeImmutable $now): array
    {
        /** @var array<string, array<string, Value>> $groups */
        $groups = [];

        foreach ($endpoints as $endpoint) {
            $field = $fields[$endpoint['metric']] ?? null;

            if (null === $field) {
                continue;
            }

            $groups[$this->groupName($endpoint, $field, $groups)][$field] = $this->value(
                $endpoint,
                $measurements[$endpoint['id']] ?? null,
            );
        }

        uksort($groups, static fn (int|string $a, int|string $b): int => strnatcasecmp((string) $a, (string) $b));

        $devices = [];

        foreach ($groups as $name => $values) {
            $devices[] = [
                'device' => (string) $name,
                ...array_fill_keys(array_values($fields), null),
                ...$values,
                'possiblyOffline' => $this->isPossiblyOffline($values, $now),
            ];
        }

        return $devices;
    }

    /**
     * Mehrfachsteckdosen können dieselbe Metrik mehrmals liefern. Statt den ersten Wert
     * zu überschreiben, bekommt jeder weitere eine eigene Gruppe.
     *
     * @param array<string, mixed>                $endpoint
     * @param array<string, array<string, Value>> $groups
     */
    private function groupName(array $endpoint, string $field, array $groups): string
    {
        $name = (string) $endpoint['name'];

        foreach ([(string) $endpoint['device'], $name] as $candidate) {
            if ('' !== $candidate && !isset($groups[$candidate][$field])) {
                return $candidate;
            }
        }

        return sprintf('%s (%d)', $name, $endpoint['id']);
    }

    /**
     * @param array<string, mixed>      $endpoint
     * @param array<string, mixed>|null $measurement
     *
     * @return Value
     */
    private function value(array $endpoint, ?array $measurement): array
    {
        return [
            'endpointId' => $endpoint['id'],
            'value' => $measurement['value'] ?? null,
            'unit' => $endpoint['unit'],
            'measuredAt' => $measurement['measuredAt'] ?? null,
            'sourceUpdatedAt' => $measurement['sourceUpdatedAt'] ?? null,
            'error' => $endpoint['lastError'],
        ];
    }

    /** @param array<string, Value> $values */
    private function isPossiblyOffline(array $values, DateTimeImmutable $now): bool
    {
        $sourceUpdates = [];

        foreach ($values as $value) {
            if (null !== $value['error'] || null === $value['measuredAt']) {
                return true;
            }

            if (new DateTimeImmutable($value['measuredAt']) < $now->modify(self::MAX_POLL_AGE)) {
                return true;
            }

            if (null !== $value['sourceUpdatedAt']) {
                $sourceUpdates[] = new DateTimeImmutable($value['sourceUpdatedAt']);
            }
        }

        // Der neueste Wert zählt: Eine Solltemperatur ändert sich oft tagelang nicht.
        return [] !== $sourceUpdates && max($sourceUpdates) < $now->modify(self::MAX_SOURCE_AGE);
    }
}
