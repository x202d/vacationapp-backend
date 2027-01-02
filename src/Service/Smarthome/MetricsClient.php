<?php

namespace App\Service\Smarthome;

use DateTimeImmutable;
use SensitiveParameter;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Liest Endpunkte und Messwerte aus SmarthomeMetrics. Schreibende Aufrufe sind bewusst nicht vorgesehen.
 */
final readonly class MetricsClient
{
    private const int CURRENT_CACHE_SECONDS = 30;

    private const int SERIES_CACHE_SECONDS = 300;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,

        // "default::" liefert null, falls die Variable auf dem Server noch fehlt.
        #[Autowire('%env(default::METRICS_API_URL)%')]
        private ?string $apiUrl,

        #[SensitiveParameter]
        #[Autowire('%env(default::METRICS_API_TOKEN)%')]
        private ?string $apiToken,
    ) {
    }

    /**
     * @return array{endpoints: list<array<string, mixed>>, latest: list<array<string, mixed>>}
     *
     * @throws MetricsException
     */
    public function fetchCurrent(): array
    {
        /** @var array{endpoints: list<array<string, mixed>>, latest: list<array<string, mixed>>} $current */
        $current = $this->fetch('smarthome_metrics_current', self::CURRENT_CACHE_SECONDS, [
            'endpoints' => ['/api/endpoints', []],
            'latest' => ['/api/measurements/latest', []],
        ]);

        return $current;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws MetricsException
     */
    public function fetchSeries(int $endpointId, DateTimeImmutable $from, DateTimeImmutable $to, int $interval): array
    {
        $key = sprintf('smarthome_metrics_series_%d_%d_%d_%d', $endpointId, $from->getTimestamp(), $to->getTimestamp(), $interval);

        return $this->fetch($key, self::SERIES_CACHE_SECONDS, [
            'series' => $this->seriesRequest($endpointId, $from, $to, $interval),
        ])['series'];
    }

    /**
     * @param list<int> $endpointIds
     *
     * @return array<int, list<array<string, mixed>>> Endpunkt-ID => Messwerte
     *
     * @throws MetricsException
     */
    public function fetchSeriesOfMany(array $endpointIds, DateTimeImmutable $from, DateTimeImmutable $to, int $interval): array
    {
        $key = sprintf('smarthome_metrics_many_%s_%d_%d_%d', implode('-', $endpointIds), $from->getTimestamp(), $to->getTimestamp(), $interval);
        $requests = [];

        foreach ($endpointIds as $endpointId) {
            $requests[$endpointId] = $this->seriesRequest($endpointId, $from, $to, $interval);
        }

        return $this->fetch($key, self::SERIES_CACHE_SECONDS, $requests);
    }

    /** @return array{string, array<string, int|string>} */
    private function seriesRequest(int $endpointId, DateTimeImmutable $from, DateTimeImmutable $to, int $interval): array
    {
        return ['/api/measurements/series', [
            'endpoint' => $endpointId,
            'from' => $from->format(DATE_ATOM),
            'to' => $to->format(DATE_ATOM),
            'interval' => $interval,
        ]];
    }

    /**
     * @template TName of array-key
     *
     * @param array<TName, array{string, array<string, int|string>}> $requests Name => Pfad und Parameter
     *
     * @return array<TName, list<array<string, mixed>>>
     *
     * @throws MetricsException
     */
    private function fetch(string $cacheKey, int $cacheSeconds, array $requests): array
    {
        if (null === $this->apiUrl || '' === $this->apiUrl || null === $this->apiToken || '' === $this->apiToken) {
            throw MetricsException::notConfigured();
        }

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($cacheSeconds, $requests): array {
            $item->expiresAfter($cacheSeconds);
            $responses = [];

            try {
                // Alle Anfragen starten, bevor die erste Antwort gelesen wird, damit sie parallel laufen.
                foreach ($requests as $name => [$path, $query]) {
                    $responses[$name] = $this->request($path, $query);
                }

                return array_map($this->readData(...), $responses);
            } catch (ExceptionInterface $exception) {
                throw MetricsException::unavailable($exception->getMessage(), $exception);
            } finally {
                // Eine ungelesene Fehlerantwort würde sonst in ihrem Destruktor eine weitere Exception werfen.
                foreach ($responses as $response) {
                    $response->cancel();
                }
            }
        });
    }

    /**
     * @param array<string, int|string> $query
     *
     * @throws ExceptionInterface
     */
    private function request(string $path, array $query): ResponseInterface
    {
        return $this->httpClient->request('GET', rtrim((string) $this->apiUrl, '/').$path, [
            'query' => $query,
            'auth_bearer' => $this->apiToken,
            'headers' => ['Accept' => 'application/json'],
            'timeout' => 5,
            'max_duration' => 10,
            'max_redirects' => 0,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ExceptionInterface
     */
    private function readData(ResponseInterface $response): array
    {
        $data = $response->toArray()['data'] ?? null;

        if (!is_array($data)) {
            throw MetricsException::unavailable('Unerwartetes Antwortformat.');
        }

        return array_values($data);
    }
}
