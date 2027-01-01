<?php

namespace App\Tests\Service\Smarthome;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use App\Service\Smarthome\SmarthomeOverviewBuilder;

final class SmarthomeOverviewBuilderTest extends TestCase
{
    private const string NOW = '2027-01-01T12:00:00+00:00';

    public function testGroupsByDeviceAndHidesInternalFields(): void
    {
        $result = $this->build(
            [
                $this->endpoint(1, 'temperature', 'Bad', '°C'),
                $this->endpoint(2, 'setpoint_temperature', 'Bad', '°C'),
                $this->endpoint(3, 'power', 'Waschmaschine', 'W'),
                $this->endpoint(4, 'humidity', 'Bad', '%'),
            ],
            [$this->measurement(1, 21.4), $this->measurement(2, 22.0), $this->measurement(3, 0.0)],
        );

        self::assertCount(1, $result['temperatures']);
        $bath = $result['temperatures'][0];
        self::assertSame('Bad', $bath['device']);
        self::assertSame(21.4, $bath['current']['value']);
        self::assertSame(22.0, $bath['setpoint']['value']);
        self::assertFalse($bath['possiblyOffline']);
        self::assertArrayNotHasKey('stateId', $bath['current']);

        self::assertCount(1, $result['plugs']);
        self::assertSame(0.0, $result['plugs'][0]['power']['value']);
        self::assertNull($result['plugs'][0]['voltage']);
        self::assertNull($result['plugs'][0]['current']);
    }

    public function testSkipsDisabledEndpoints(): void
    {
        $result = $this->build(
            [['enabled' => false] + $this->endpoint(1, 'power', 'Lampe', 'W')],
            [$this->measurement(1, 5.0)],
        );

        self::assertSame(['temperatures' => [], 'plugs' => []], $result);
    }

    public function testFallsBackToNameWithoutDevice(): void
    {
        $result = $this->build([$this->endpoint(1, 'power', null, 'W')], [$this->measurement(1, 5.0)]);

        self::assertSame('Endpunkt 1', $result['plugs'][0]['device']);
    }

    public function testKeepsDuplicateMetricsOfOneDevice(): void
    {
        $result = $this->build(
            [$this->endpoint(1, 'power', 'Leiste', 'W'), $this->endpoint(2, 'power', 'Leiste', 'W')],
            [$this->measurement(1, 5.0), $this->measurement(2, 7.0)],
        );

        self::assertSame(['Endpunkt 2', 'Leiste'], array_column($result['plugs'], 'device'));
        self::assertSame(7.0, $result['plugs'][0]['power']['value']);
        self::assertSame(5.0, $result['plugs'][1]['power']['value']);
    }

    public function testMarksMissingMeasurementAsPossiblyOffline(): void
    {
        $plug = $this->build([$this->endpoint(1, 'power', 'Lampe', 'W')], [])['plugs'][0];

        self::assertNull($plug['power']['value']);
        self::assertTrue($plug['possiblyOffline']);
    }

    public function testMarksPollErrorAsPossiblyOffline(): void
    {
        $plug = $this->build(
            [['lastError' => 'Datenpunkt fehlt'] + $this->endpoint(1, 'power', 'Lampe', 'W')],
            [$this->measurement(1, 5.0)],
        )['plugs'][0];

        self::assertSame('Datenpunkt fehlt', $plug['power']['error']);
        self::assertTrue($plug['possiblyOffline']);
    }

    public function testMarksOldPollAsPossiblyOffline(): void
    {
        $plug = $this->build(
            [$this->endpoint(1, 'power', 'Lampe', 'W')],
            [$this->measurement(1, 5.0, measuredAt: '2027-01-01T11:49:00+00:00')],
        )['plugs'][0];

        self::assertTrue($plug['possiblyOffline']);
    }

    public function testNewestSourceUpdateOfDeviceCounts(): void
    {
        $old = '2026-12-30T12:00:00+00:00';
        $endpoints = [
            $this->endpoint(1, 'temperature', 'Bad', '°C'),
            $this->endpoint(2, 'setpoint_temperature', 'Bad', '°C'),
        ];

        $online = $this->build($endpoints, [
            $this->measurement(1, 21.0),
            $this->measurement(2, 22.0, sourceUpdatedAt: $old),
        ]);
        $offline = $this->build($endpoints, [
            $this->measurement(1, 21.0, sourceUpdatedAt: $old),
            $this->measurement(2, 22.0, sourceUpdatedAt: $old),
        ]);

        self::assertFalse($online['temperatures'][0]['possiblyOffline']);
        self::assertTrue($offline['temperatures'][0]['possiblyOffline']);
    }

    /**
     * @param list<array<string, mixed>> $endpoints
     * @param list<array<string, mixed>> $latest
     *
     * @return array{temperatures: list<array<string, mixed>>, plugs: list<array<string, mixed>>}
     */
    private function build(array $endpoints, array $latest): array
    {
        return new SmarthomeOverviewBuilder()->build($endpoints, $latest, new DateTimeImmutable(self::NOW));
    }

    /** @return array<string, mixed> */
    private function endpoint(int $id, string $metric, ?string $device, string $unit): array
    {
        return [
            'id' => $id,
            'name' => 'Endpunkt '.$id,
            'device' => $device,
            'metric' => $metric,
            'stateId' => 'tuya.0.'.$id,
            'unit' => $unit,
            'enabled' => true,
            'lastError' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function measurement(
        int $endpointId,
        float $value,
        string $measuredAt = self::NOW,
        string $sourceUpdatedAt = self::NOW,
    ): array {
        return [
            'endpointId' => $endpointId,
            'value' => $value,
            'measuredAt' => $measuredAt,
            'sourceUpdatedAt' => $sourceUpdatedAt,
        ];
    }
}
