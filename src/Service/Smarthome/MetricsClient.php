<?php

namespace App\Service\Smarthome;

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
    private const int CACHE_SECONDS = 30;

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
        if (null === $this->apiUrl || '' === $this->apiUrl || null === $this->apiToken || '' === $this->apiToken) {
            throw MetricsException::notConfigured();
        }

        return $this->cache->get('smarthome_metrics_current', function (ItemInterface $item): array {
            $item->expiresAfter(self::CACHE_SECONDS);

            $responses = [];

            try {
                // Beide Anfragen starten, bevor die erste Antwort gelesen wird, damit sie parallel laufen.
                $responses['endpoints'] = $this->request('/api/endpoints');
                $responses['latest'] = $this->request('/api/measurements/latest');

                return [
                    'endpoints' => $this->readData($responses['endpoints']),
                    'latest' => $this->readData($responses['latest']),
                ];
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

    /** @throws ExceptionInterface */
    private function request(string $path): ResponseInterface
    {
        return $this->httpClient->request('GET', rtrim((string) $this->apiUrl, '/').$path, [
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
