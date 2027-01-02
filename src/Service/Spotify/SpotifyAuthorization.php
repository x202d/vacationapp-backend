<?php

namespace App\Service\Spotify;

use DateTimeImmutable;
use SensitiveParameter;
use Doctrine\DBAL\LockMode;
use Psr\Log\LoggerInterface;
use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Spotify\SpotifyConnection;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Anmeldung bei Spotify (Authorization Code Flow) und Verwaltung der Tokens je Benutzer.
 */
final readonly class SpotifyAuthorization
{
    private const string AUTHORIZE_URL = 'https://accounts.spotify.com/authorize';

    private const string TOKEN_URL = 'https://accounts.spotify.com/api/token';

    private const string SCOPES = 'user-read-playback-state user-modify-playback-state';

    private const int STATE_LIFETIME_SECONDS = 600;

    /** So lange vor dem Ablauf wird ein Access Token schon erneuert. */
    private const int EXPIRY_MARGIN_SECONDS = 60;

    public function __construct(
        private HttpClientInterface $httpClient,
        private EntityManagerInterface $em,
        private TokenCipher $cipher,
        private LoggerInterface $logger,
        #[SensitiveParameter]
        #[Autowire('%kernel.secret%')]
        private string $secret,
        #[Autowire('%env(APP_FRONTEND_URL)%')]
        private string $frontendUrl,

        // "default::" liefert null, falls die Variable auf dem Server noch fehlt.
        #[Autowire('%env(default::SPOTIFY_CLIENT_ID)%')]
        private ?string $clientId,
        #[SensitiveParameter]
        #[Autowire('%env(default::SPOTIFY_CLIENT_SECRET)%')]
        private ?string $clientSecret,
    ) {
    }

    /** @throws SpotifyException */
    public function authorizeUrl(User $user): string
    {
        $this->assertConfigured();

        $expiry = time() + self::STATE_LIFETIME_SECONDS;
        $nonce = bin2hex(random_bytes(16));

        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'redirect_uri' => $this->redirectUri(),
            'scope' => self::SCOPES,
            'state' => implode('.', [$expiry, $nonce, $this->sign($user, $expiry, $nonce)]),
        ]);
    }

    /** @throws SpotifyException */
    public function connect(User $user, #[SensitiveParameter] string $code, string $state): void
    {
        $this->assertConfigured();

        if (!$this->isValidState($user, $state)) {
            throw new SpotifyException(SpotifyError::AuthorizationFailed, 'Ungültiger oder abgelaufener state.');
        }

        $tokens = $this->requestTokens([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
        ]);

        if (null === $tokens || !isset($tokens['refresh_token'])) {
            throw new SpotifyException(SpotifyError::AuthorizationFailed, 'Spotify hat den Code abgelehnt.');
        }

        $connection = $this->em->find(SpotifyConnection::class, $user->getId()) ?? new SpotifyConnection($user);
        $this->store($connection, $tokens);
        $this->em->persist($connection);
        $this->em->flush();
    }

    public function disconnect(User $user): void
    {
        $connection = $this->em->find(SpotifyConnection::class, $user->getId());

        if (null !== $connection) {
            $this->em->remove($connection);
            $this->em->flush();
        }
    }

    /**
     * @param string|null $rejectedToken Token, das Spotify trotz gültiger Laufzeit abgelehnt hat
     *
     * @throws SpotifyException
     */
    public function accessToken(User $user, #[SensitiveParameter] ?string $rejectedToken = null): string
    {
        $this->assertConfigured();

        $connection = $this->em->find(SpotifyConnection::class, $user->getId())
            ?? throw new SpotifyException(SpotifyError::NotConnected);

        return $this->usableToken($connection, $rejectedToken) ?? $this->refresh($user, $rejectedToken);
    }

    private function isConfigured(): bool
    {
        return !in_array($this->clientId, [null, ''], true)
            && !in_array($this->clientSecret, [null, ''], true)
            && '' !== $this->frontendUrl;
    }

    private function usableToken(SpotifyConnection $connection, ?string $rejectedToken): ?string
    {
        $token = $connection->isAccessTokenExpired() ? null : $this->cipher->decrypt($connection->getAccessToken());

        return $token === $rejectedToken ? null : $token;
    }

    /**
     * Ein Refresh Token kann beim Erneuern ersetzt und damit ungültig werden. Die Sperre verhindert, dass
     * zwei gleichzeitige Anfragen dasselbe Token verwenden und die zweite die Verbindung verliert.
     *
     * @throws SpotifyException
     */
    private function refresh(User $user, ?string $rejectedToken): string
    {
        // Eine Exception innerhalb der Transaktion würde den EntityManager schließen, daher als Rückgabewert.
        $result = $this->em->wrapInTransaction(function () use ($user, $rejectedToken): string|SpotifyException {
            $connection = $this->em->find(SpotifyConnection::class, $user->getId(), LockMode::PESSIMISTIC_WRITE);

            if (null === $connection) {
                return new SpotifyException(SpotifyError::NotConnected);
            }

            $token = $this->usableToken($connection, $rejectedToken);

            if (null !== $token) {
                return $token;
            }

            $refreshToken = $this->cipher->decrypt($connection->getRefreshToken());

            try {
                $tokens = null === $refreshToken
                    ? null
                    : $this->requestTokens(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
            } catch (SpotifyException $exception) {
                return $exception;
            }

            if (null === $tokens) {
                // Abgelaufen (nach 180 Tagen) oder widerrufen: Der Benutzer muss sich neu anmelden.
                $this->em->remove($connection);

                return new SpotifyException(SpotifyError::NotConnected);
            }

            $this->store($connection, $tokens);

            return $tokens['access_token'];
        });

        return $result instanceof SpotifyException ? throw $result : $result;
    }

    /** @param array{access_token: string, expires_in: int, refresh_token?: string} $tokens */
    private function store(SpotifyConnection $connection, #[SensitiveParameter] array $tokens): void
    {
        $lifetime = max(0, $tokens['expires_in'] - self::EXPIRY_MARGIN_SECONDS);
        $connection->setAccessToken(
            $this->cipher->encrypt($tokens['access_token']),
            new DateTimeImmutable(sprintf('+%d seconds', $lifetime)),
        );

        if (isset($tokens['refresh_token'])) {
            $connection->setRefreshToken($this->cipher->encrypt($tokens['refresh_token']));
        }
    }

    /**
     * @param array<string, string> $parameters
     *
     * @return array{access_token: string, expires_in: int, refresh_token?: string}|null null, wenn Code oder Refresh Token ungültig sind
     *
     * @throws SpotifyException
     */
    private function requestTokens(#[SensitiveParameter] array $parameters): ?array
    {
        try {
            $response = $this->httpClient->request('POST', self::TOKEN_URL, [
                'auth_basic' => [(string) $this->clientId, (string) $this->clientSecret],
                'body' => $parameters,
                'timeout' => 5,
                'max_duration' => 10,
                'max_redirects' => 0,
            ]);
            $status = $response->getStatusCode();
            $data = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new SpotifyException(SpotifyError::Unavailable, 'Spotify-Anmeldung nicht erreichbar.', previous: $exception);
        }

        if (200 === $status && is_string($data['access_token'] ?? null)) {
            /** @var array{access_token: string, expires_in: int, refresh_token?: string} $tokens */
            $tokens = $data + ['expires_in' => 3600];

            return $tokens;
        }

        $error = is_string($data['error'] ?? null) ? $data['error'] : 'unbekannt';

        if ('invalid_grant' === $error) {
            return null;
        }

        $this->logger->error('Spotify lehnt die Anmeldung der App ab.', ['status' => $status, 'error' => $error]);

        throw new SpotifyException(SpotifyError::Unavailable, sprintf('Spotify-Anmeldung: HTTP %d (%s).', $status, $error));
    }

    private function redirectUri(): string
    {
        // Spotify verbietet "localhost". Das Frontend leitet von 127.0.0.1 dorthin zurück.
        return str_replace('://localhost', '://127.0.0.1', rtrim($this->frontendUrl, '/')).'/spotify/callback';
    }

    private function isValidState(User $user, string $state): bool
    {
        $parts = explode('.', $state);

        return 3 === count($parts)
            && hash_equals($this->sign($user, (int) $parts[0], $parts[1]), $parts[2])
            && (int) $parts[0] >= time();
    }

    /** Bindet die Anmeldung an den Benutzer, damit niemand einem anderen sein Spotify-Konto unterschieben kann. */
    private function sign(User $user, int $expiry, string $nonce): string
    {
        return hash_hmac('sha256', implode('|', ['spotify-state', $user->getId()?->toRfc4122(), $expiry, $nonce]), $this->secret);
    }

    /** @throws SpotifyException */
    private function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new SpotifyException(SpotifyError::NotConfigured);
        }
    }
}
