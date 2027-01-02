<?php

namespace App\Tests\Service\Smarthome;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use App\Service\Smarthome\HistoryRange;
use App\Service\Smarthome\MetricsClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use App\Service\Smarthome\SmarthomeHistoryProvider;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SmarthomeHistoryProviderTest extends TestCase
{
    public function testFillsGapsAndCachesWithinOneInterval(): void
    {
        $queries = [];
        $provider = $this->provider($queries, [
            ['time' => '2026-12-31T12:00:00+00:00', 'avg' => 20.5, 'min' => 20, 'max' => 21, 'count' => 5],
            ['time' => '2027-01-01T11:55:00+00:00', 'avg' => 22, 'min' => 22, 'max' => 22, 'count' => 5],
        ]);

        $points = $provider->history(7, HistoryRange::Day, new DateTimeImmutable('2027-01-01T13:03:20+01:00'));
        $provider->history(7, HistoryRange::Day, new DateTimeImmutable('2027-01-01T12:04:59+00:00'));

        self::assertCount(288, $points);
        self::assertSame(['time' => '2026-12-31T12:00:00+00:00', 'avg' => 20.5, 'min' => 20, 'max' => 21], $points[0]);
        self::assertSame(['time' => '2026-12-31T12:05:00+00:00', 'avg' => null, 'min' => null, 'max' => null], $points[1]);
        self::assertSame(22, $points[287]['avg']);
        self::assertSame([[
            'endpoint' => '7',
            'from' => '2026-12-31T12:00:00+00:00',
            'to' => '2027-01-01T12:00:00+00:00',
            'interval' => '300',
        ]], $queries);
    }

    public function testHourUsesMinutesAndEndsWithLastCompleteMinute(): void
    {
        $queries = [];
        $points = $this->provider($queries, [])
            ->history(7, HistoryRange::Hour, new DateTimeImmutable('2027-01-01T12:03:20Z'));

        self::assertSame('2027-01-01T11:03:00+00:00', $points[0]['time']);
        self::assertSame('2027-01-01T12:02:00+00:00', $points[59]['time']);
        self::assertSame('60', $queries[0]['interval']);
    }

    #[DataProvider('ranges')]
    public function testPointsPerRange(string $range, int $expected): void
    {
        $queries = [];
        $points = $this->provider($queries, [])
            ->history(1, HistoryRange::from($range), new DateTimeImmutable('2027-01-01T12:00:00Z'));

        self::assertCount($expected, $points);
    }

    /** @return iterable<array{string, int}> */
    public static function ranges(): iterable
    {
        yield ['1h', 60];
        yield ['12h', 144];
        yield ['24h', 288];
        yield ['7d', 168];
        yield ['30d', 120];
    }

    /**
     * @param list<array<mixed>>         $queries
     * @param list<array<string, mixed>> $rows
     */
    private function provider(array &$queries, array $rows): SmarthomeHistoryProvider
    {
        $http = new MockHttpClient(static function (string $method, string $url) use (&$queries, $rows): MockResponse {
            self::assertSame('/api/measurements/series', parse_url($url, PHP_URL_PATH));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $queries[] = $query;

            return new MockResponse((string) json_encode(['data' => $rows, 'interval' => 300]));
        });

        return new SmarthomeHistoryProvider(new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test', 'secret'));
    }
}
