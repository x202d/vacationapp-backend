<?php

namespace App\Tests\Service\Smarthome;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use App\Service\Smarthome\HistoryRange;
use App\Service\Smarthome\MetricsClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use App\Service\Smarthome\SmarthomeEnergyProvider;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SmarthomeEnergyProviderTest extends TestCase
{
    /** @var list<array<mixed>> */
    private array $queries = [];

    public function testSumsTodayAndMonthPerPlug(): void
    {
        // Gerät 1: 100 W, Gerät 2: 2 kW, Gerät 3: ohne Messwerte
        $provider = $this->provider(static fn (array $query): array => match ($query['endpoint']) {
            '1' => array_fill(0, 12, ['avg' => 100]),
            '2' => '300' === $query['interval'] ? [] : array_fill(0, 3, ['avg' => 2]),
            default => [],
        });

        $result = $provider->consumption([
            ['id' => 1, 'unit' => 'W'],
            ['id' => 2, 'unit' => 'kW'],
            ['id' => 3, 'unit' => 'W'],
        ], new DateTimeImmutable('2027-01-15T12:03:20Z'));

        self::assertSame([
            ['endpointId' => 1, 'today' => 0.1, 'month' => 1.3],
            ['endpointId' => 2, 'today' => null, 'month' => 6.0],
            ['endpointId' => 3, 'today' => null, 'month' => null],
        ], $result);
        self::assertSame(
            ['endpoint' => '1', 'from' => '2027-01-15T00:00:00+01:00', 'to' => '2027-01-15T12:00:00+00:00', 'interval' => '300'],
            $this->queries[0],
        );
        self::assertSame(
            ['endpoint' => '1', 'from' => '2027-01-01T00:00:00+01:00', 'to' => '2027-01-15T00:00:00+01:00', 'interval' => '3600'],
            $this->queries[3],
        );
    }

    /** @param list<string> $expectedStarts */
    #[DataProvider('dayBoundaries')]
    public function testDayStartsAtLocalMidnight(string $now, array $expectedStarts): void
    {
        $this->provider(static fn (): array => [])->consumption([['id' => 1, 'unit' => 'W']], new DateTimeImmutable($now));

        self::assertSame($expectedStarts, array_column($this->queries, 'from'));
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function dayBoundaries(): iterable
    {
        yield 'erster Tag des Monats' => ['2027-01-31T23:30:00Z', ['2027-02-01T00:00:00+01:00']];
        yield 'kurz nach Mitternacht' => ['2027-01-31T23:02:00Z', []];
        yield 'nach der Zeitumstellung' => ['2027-03-30T10:00:00Z', ['2027-03-30T00:00:00+02:00', '2027-03-01T00:00:00+01:00']];
    }

    public function testWithoutPlugsNothingIsRequested(): void
    {
        self::assertSame([], $this->provider(static fn (): array => [])->consumption([], new DateTimeImmutable()));
        self::assertSame([], $this->queries);
    }

    public function testRangeUsesHoursForAMonthAndReportsCoverage(): void
    {
        $provider = $this->provider(static fn (): array => array_fill(0, 72, ['avg' => 50]));

        $result = $provider->rangeConsumption(['id' => 1, 'unit' => 'W'], HistoryRange::Month, new DateTimeImmutable('2027-01-31T12:00:00Z'));

        self::assertSame(['kwh' => 3.6, 'coverage' => 0.1], $result);
        self::assertSame('3600', $this->queries[0]['interval']);
    }

    public function testRangeWithoutValues(): void
    {
        $result = $this->provider(static fn (): array => [])
            ->rangeConsumption(['id' => 1, 'unit' => 'W'], HistoryRange::Hour, new DateTimeImmutable('2027-01-31T12:00:00Z'));

        self::assertSame(['kwh' => null, 'coverage' => 0.0], $result);
    }

    /** @param callable(array<mixed>): list<array<string, mixed>> $rows */
    private function provider(callable $rows): SmarthomeEnergyProvider
    {
        $http = new MockHttpClient(function (string $method, string $url) use ($rows): MockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->queries[] = $query;

            return new MockResponse((string) json_encode(['data' => $rows($query)]));
        });

        return new SmarthomeEnergyProvider(new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test', 'secret'));
    }
}
