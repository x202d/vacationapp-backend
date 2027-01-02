<?php

namespace App\Service\Spotify;

use App\Entity\Security\User;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Liest und steuert die Wiedergabe über die Spotify Web API.
 */
final readonly class SpotifyPlayer
{
    private const string API_URL = 'https://api.spotify.com/v1';

    private const string BLOCKED_KEY = 'spotify_blocked_until';

    private const int DEFAULT_RETRY_SECONDS = 5;

    public function __construct(
        private HttpClientInterface $httpClient,
        private SpotifyAuthorization $authorization,
        private CacheItemPoolInterface $cache,
    ) {
    }

    /**
     * @return array<string, mixed>|null null, wenn kein Gerät aktiv ist
     *
     * @throws SpotifyException
     */
    public function state(User $user): ?array
    {
        $data = $this->request($user, 'GET', '/me/player', ['query' => ['additional_types' => 'episode']]);

        if ([] === $data) {
            return null;
        }

        // Bei Werbung und privaten Inhalten fehlt der Titel, bei Podcasts gibt es "show" statt "artists" und "album".
        $item = $data['item'] ?? [];
        $album = $item['album'] ?? $item['show'] ?? [];
        $device = $data['device'] ?? null;

        return [
            'trackId' => $item['id'] ?? null,
            'title' => $item['name'] ?? null,
            'artist' => isset($item['artists']) ? implode(', ', array_column($item['artists'], 'name')) : null,
            'album' => $album['name'] ?? null,
            'imageUrl' => $item['images'][0]['url'] ?? $album['images'][0]['url'] ?? null,
            'isPlaying' => true === ($data['is_playing'] ?? false),
            'progressMs' => $data['progress_ms'] ?? null,
            'durationMs' => $item['duration_ms'] ?? null,
            'device' => null === $device ? null : [
                'id' => $device['id'] ?? null,
                'name' => $device['name'] ?? '',
                'volume' => $device['volume_percent'] ?? null,
                'supportsVolume' => $device['supports_volume'] ?? null !== ($device['volume_percent'] ?? null),
            ],
        ];
    }

    /**
     * @return list<array{id: string, name: string}> Nur Geräte, die sich steuern lassen
     *
     * @throws SpotifyException
     */
    public function devices(User $user): array
    {
        $devices = [];

        foreach ($this->request($user, 'GET', '/me/player/devices')['devices'] ?? [] as $device) {
            if (isset($device['id']) && true !== ($device['is_restricted'] ?? false)) {
                $devices[] = ['id' => $device['id'], 'name' => $device['name'] ?? $device['id']];
            }
        }

        return $devices;
    }

    /** @throws SpotifyException */
    public function play(User $user): void
    {
        $this->request($user, 'PUT', '/me/player/play');
    }

    /** @throws SpotifyException */
    public function pause(User $user): void
    {
        $this->request($user, 'PUT', '/me/player/pause');
    }

    /** @throws SpotifyException */
    public function next(User $user): void
    {
        $this->request($user, 'POST', '/me/player/next');
    }

    /** @throws SpotifyException */
    public function previous(User $user): void
    {
        $this->request($user, 'POST', '/me/player/previous');
    }

    /** @throws SpotifyException */
    public function volume(User $user, int $percent): void
    {
        $this->request($user, 'PUT', '/me/player/volume', ['query' => ['volume_percent' => $percent]]);
    }

    /** @throws SpotifyException */
    public function seek(User $user, int $positionMs): void
    {
        $this->request($user, 'PUT', '/me/player/seek', ['query' => ['position_ms' => $positionMs]]);
    }

    /**
     * Ohne "play" behält Spotify den Zustand bei: Laufende Musik läuft weiter, pausierte bleibt pausiert.
     *
     * @throws SpotifyException
     */
    public function transfer(User $user, string $deviceId): void
    {
        try {
            $this->request($user, 'PUT', '/me/player', ['json' => ['device_ids' => [$deviceId]]]);
        } catch (SpotifyException $exception) {
            throw SpotifyError::NoActiveDevice === $exception->error ? new SpotifyException(SpotifyError::DeviceNotFound, $exception->getMessage(), previous: $exception) : $exception;
        }
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     *
     * @throws SpotifyException
     */
    private function request(User $user, string $method, string $path, array $options = []): array
    {
        $this->assertNotBlocked();

        if ('GET' !== $method && !isset($options['json'])) {
            // Ohne diesen Header lehnt Spotify Befehle ohne Inhalt mit 411 ab.
            $options['headers'] = ['Content-Length' => '0'];
        }

        $token = $this->authorization->accessToken($user);

        try {
            $response = $this->send($method, $path, $token, $options);

            if (401 === $response->getStatusCode()) {
                $token = $this->authorization->accessToken($user, $token);
                $response = $this->send($method, $path, $token, $options);
            }

            $status = $response->getStatusCode();
            $content = $response->getContent(false);
            $retryAfter = $response->getHeaders(false)['retry-after'][0] ?? null;
        } catch (ExceptionInterface $exception) {
            throw new SpotifyException(SpotifyError::Unavailable, 'Spotify ist nicht erreichbar.', previous: $exception);
        }

        // Befehle antworten teils mit leerem oder ungültigem JSON, das ist kein Fehler.
        $data = json_decode($content, true);
        $data = is_array($data) ? $data : [];

        if ($status >= 200 && $status < 300) {
            return $data;
        }

        $message = sprintf('Spotify antwortet auf %s %s mit HTTP %d: %s', $method, $path, $status, $data['error']['message'] ?? '-');

        if (429 === $status) {
            $seconds = max(1, is_numeric($retryAfter) ? (int) $retryAfter : self::DEFAULT_RETRY_SECONDS);
            $this->block($seconds);

            throw new SpotifyException(SpotifyError::RateLimited, $message, $seconds);
        }

        throw new SpotifyException(match (true) {
            403 === $status && 'GET' !== $method => SpotifyError::CommandRejected, 403 === $status => SpotifyError::Forbidden, 404 === $status => SpotifyError::NoActiveDevice, default => SpotifyError::Unavailable,
        }, $message);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws ExceptionInterface
     */
    private function send(string $method, string $path, string $token, array $options): ResponseInterface
    {
        return $this->httpClient->request($method, self::API_URL.$path, $options + [
            'auth_bearer' => $token,
            'timeout' => 5,
            'max_duration' => 10,
            'max_redirects' => 0,
        ]);
    }

    /** Das Kontingent gilt für alle Benutzer zusammen, deshalb gilt auch die Sperre für alle. */
    private function block(int $seconds): void
    {
        $item = $this->cache->getItem(self::BLOCKED_KEY);
        $this->cache->save($item->set(time() + $seconds)->expiresAfter($seconds));
    }

    /** @throws SpotifyException */
    private function assertNotBlocked(): void
    {
        $remaining = (int) $this->cache->getItem(self::BLOCKED_KEY)->get() - time();

        if ($remaining > 0) {
            throw new SpotifyException(SpotifyError::RateLimited, retryAfter: $remaining);
        }
    }
}
