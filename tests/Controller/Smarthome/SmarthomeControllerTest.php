<?php

namespace App\Tests\Controller\Smarthome;

use Psr\Log\NullLogger;
use PHPUnit\Framework\TestCase;
use App\Service\Smarthome\MetricsClient;
use Symfony\Component\HttpFoundation\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use App\Controller\Smarthome\SmarthomeController;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Service\Smarthome\SmarthomeEnergyProvider;
use App\Service\Smarthome\SmarthomeHistoryProvider;
use App\Service\Smarthome\SmarthomeOverviewBuilder;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SmarthomeControllerTest extends TestCase
{
    public function testReturnsOverviewAndCachesMetricsResponses(): void
    {
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = [$method, $url];
            self::assertContains('Authorization: Bearer secret', $options['headers']);

            return new MockResponse((string) json_encode(['data' => str_ends_with($url, '/endpoints')
                ? [['id' => 1, 'name' => 'Lampe', 'device' => null, 'metric' => 'power', 'unit' => 'W', 'enabled' => true, 'lastError' => null]]
                : [['endpointId' => 1, 'value' => 12, 'measuredAt' => gmdate(DATE_ATOM), 'sourceUpdatedAt' => null]],
            ]));
        });
        $client = new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test/', 'secret');

        $response = $this->overview($client);
        $this->overview($client);

        self::assertSame(200, $response->getStatusCode());
        $plug = json_decode((string) $response->getContent(), true)['plugs'][0];
        self::assertSame('Lampe', $plug['device']);
        self::assertSame(12, $plug['power']['value']);
        self::assertFalse($plug['possiblyOffline']);
        self::assertSame([
            ['GET', 'https://metrics.test/api/endpoints'],
            ['GET', 'https://metrics.test/api/measurements/latest'],
        ], $requests);
    }

    #[DataProvider('failures')]
    public function testMetricsFailureBecomesBadGateway(MockResponse $failure): void
    {
        $http = new MockHttpClient(static fn (): MockResponse => clone $failure);

        $response = $this->overview(new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test', 'secret'));

        self::assertSame(502, $response->getStatusCode());
        self::assertSame('{"message":"Smarthome data is unavailable."}', $response->getContent());
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function failures(): iterable
    {
        yield 'Token abgelehnt' => [new MockResponse('', ['http_code' => 401])];
        yield 'Serverfehler' => [new MockResponse('', ['http_code' => 500])];
        yield 'Timeout' => [new MockResponse('', ['error' => 'Idle timeout reached'])];
        yield 'kein JSON' => [new MockResponse('<html>')];
        yield 'data fehlt' => [new MockResponse('{}')];
    }

    #[DataProvider('missingConfiguration')]
    public function testMissingConfigurationBecomesServiceUnavailable(?string $url, ?string $token): void
    {
        $response = $this->overview(new MetricsClient(new MockHttpClient([]), new ArrayAdapter(), $url, $token));

        self::assertSame(503, $response->getStatusCode());
    }

    /** @return iterable<array{string|null, string|null}> */
    public static function missingConfiguration(): iterable
    {
        yield [null, null];
        yield ['', 'secret'];
        yield ['https://metrics.test', ''];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('historyRequests')]
    public function testHistoryStatus(array $query, int $status): void
    {
        $endpoint = ['name' => 'x', 'device' => null, 'unit' => null, 'lastError' => null, 'enabled' => true];
        $http = new MockHttpClient(static fn (string $method, string $url): MockResponse => match (parse_url($url, PHP_URL_PATH)) {
            '/api/endpoints' => new MockResponse((string) json_encode(['data' => [
                ['id' => 1, 'metric' => 'power'] + $endpoint,
                ['id' => 2, 'metric' => 'presence'] + $endpoint,
                ['id' => 3, 'metric' => 'power', 'enabled' => false] + $endpoint,
                ['id' => 4, 'metric' => 'temperature'] + $endpoint,
            ]])),
            '/api/measurements/series' => str_contains($url, 'endpoint=4')
                ? new MockResponse('', ['http_code' => 404])
                : new MockResponse('{"data":[]}'),
            default => new MockResponse('{"data":[]}'),
        });
        $client = new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test', 'secret');

        $response = $this->controller()->history(
            new Request($query),
            $client,
            new SmarthomeOverviewBuilder(),
            new SmarthomeHistoryProvider($client),
            new SmarthomeEnergyProvider($client),
            new NullLogger(),
        );

        self::assertSame($status, $response->getStatusCode());
    }

    public function testEnergyOnlyForEnabledPowerEndpoints(): void
    {
        $http = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse((string) json_encode([
            'data' => str_ends_with($url, '/endpoints') ? [
                ['id' => 1, 'metric' => 'power', 'unit' => 'W', 'enabled' => true],
                ['id' => 2, 'metric' => 'voltage', 'unit' => 'V', 'enabled' => true],
                ['id' => 3, 'metric' => 'power', 'unit' => 'W', 'enabled' => false],
            ] : [],
        ])));
        $client = new MetricsClient($http, new ArrayAdapter(), 'https://metrics.test', 'secret');

        $response = $this->controller()->energy($client, new SmarthomeOverviewBuilder(), new SmarthomeEnergyProvider($client), new NullLogger());

        self::assertSame('{"plugs":[{"endpointId":1,"today":null,"month":null}]}', $response->getContent());
    }

    public function testEnergyFailureBecomesBadGateway(): void
    {
        $client = new MetricsClient(new MockHttpClient(new MockResponse('', ['http_code' => 500])), new ArrayAdapter(), 'https://metrics.test', 'secret');

        $response = $this->controller()->energy($client, new SmarthomeOverviewBuilder(), new SmarthomeEnergyProvider($client), new NullLogger());

        self::assertSame(502, $response->getStatusCode());
    }

    /** @return iterable<string, array{array<string, mixed>, int}> */
    public static function historyRequests(): iterable
    {
        yield 'Standardzeitraum' => [['endpoint' => '1'], 200];
        yield '1 Stunde' => [['endpoint' => '1', 'range' => '1h'], 200];
        yield '12 Stunden' => [['endpoint' => '1', 'range' => '12h'], 200];
        yield '30 Tage' => [['endpoint' => '1', 'range' => '30d'], 200];
        yield 'nicht unterstützte Metrik' => [['endpoint' => '2'], 404];
        yield 'deaktiviert' => [['endpoint' => '3'], 404];
        yield 'unbekannt' => [['endpoint' => '99'], 404];
        yield 'Metrics-API ohne Verlauf' => [['endpoint' => '4'], 502];
        yield 'ohne Endpunkt' => [[], 400];
        yield 'ungültiger Endpunkt' => [['endpoint' => '1 OR 1'], 400];
        yield 'ungültiger Zeitraum' => [['endpoint' => '1', 'range' => '1y'], 400];
        yield 'Zeitraum als Liste' => [['endpoint' => '1', 'range' => ['24h']], 400];
    }

    private function overview(MetricsClient $client): JsonResponse
    {
        return $this->controller()->overview($client, new SmarthomeOverviewBuilder(), new NullLogger());
    }

    private function controller(): SmarthomeController
    {
        $controller = new SmarthomeController();
        $controller->setContainer(new Container());

        return $controller;
    }
}
