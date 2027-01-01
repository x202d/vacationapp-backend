<?php

namespace App\Tests\Controller\Smarthome;

use Psr\Log\NullLogger;
use PHPUnit\Framework\TestCase;
use App\Service\Smarthome\MetricsClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use App\Controller\Smarthome\SmarthomeController;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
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

    private function overview(MetricsClient $client): JsonResponse
    {
        $controller = new SmarthomeController();
        $controller->setContainer(new Container());

        return $controller->overview($client, new SmarthomeOverviewBuilder(), new NullLogger());
    }
}
