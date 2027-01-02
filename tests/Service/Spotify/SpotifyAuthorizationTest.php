<?php

namespace App\Tests\Service\Spotify;

use App\Service\Spotify\SpotifyError;
use App\Entity\Spotify\SpotifyConnection;
use App\Service\Spotify\SpotifyException;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SpotifyAuthorizationTest extends SpotifyTestCase
{
    public function testAuthorizeUrlReplacesLocalhost(): void
    {
        parse_str((string) parse_url($this->authorization->authorizeUrl($this->user), PHP_URL_QUERY), $query);

        self::assertSame('http://127.0.0.1:5173/spotify/callback', $query['redirect_uri']);
        self::assertSame('client', $query['client_id']);
        self::assertSame('code', $query['response_type']);
    }

    public function testConnectStoresEncryptedTokens(): void
    {
        $this->connect();

        $connection = $this->em->find(SpotifyConnection::class, $this->user->getId());
        self::assertNotNull($connection);
        self::assertStringNotContainsString('refresh-1', $connection->getRefreshToken());
        self::assertStringNotContainsString('refresh-1', (string) base64_decode($connection->getRefreshToken(), true));
        self::assertSame('access-1', $this->authorization->accessToken($this->user));
        self::assertSame([], $this->requests);
    }

    public function testRejectsStateOfAnotherUser(): void
    {
        $state = $this->state($this->createUser('anderer'));

        $this->assertError(SpotifyError::AuthorizationFailed, fn () => $this->authorization->connect($this->user, 'code', $state));
        $this->assertError(SpotifyError::AuthorizationFailed, fn () => $this->authorization->connect($this->user, 'code', 'x'));
        self::assertSame([], $this->requests);
    }

    public function testRejectsManipulatedState(): void
    {
        [$expiry, $nonce, $signature] = explode('.', $this->state($this->user));

        $this->assertError(SpotifyError::AuthorizationFailed, fn () => $this->authorization->connect(
            $this->user,
            'code',
            implode('.', [(int) $expiry + 1000, $nonce, $signature]),
        ));
    }

    public function testInvalidCode(): void
    {
        $this->respondWith(['error' => 'invalid_grant'], 400);

        $this->assertError(SpotifyError::AuthorizationFailed, fn () => $this->authorization->connect($this->user, 'code', $this->state($this->user)));
        self::assertNull($this->em->find(SpotifyConnection::class, $this->user->getId()));
    }

    public function testRefreshKeepsOrReplacesRefreshToken(): void
    {
        $this->connect(expiresIn: 0);
        $this->respondWith(['access_token' => 'access-2', 'expires_in' => 0]);
        $this->respondWith(['access_token' => 'access-3', 'expires_in' => 0, 'refresh_token' => 'refresh-2']);
        $this->respondWith(['access_token' => 'access-4', 'expires_in' => 3600]);

        self::assertSame('access-2', $this->authorization->accessToken($this->user));
        self::assertSame('access-3', $this->authorization->accessToken($this->user));
        self::assertSame('access-4', $this->authorization->accessToken($this->user));
        self::assertSame('access-4', $this->authorization->accessToken($this->user));
        self::assertSame(
            ['refresh-1', 'refresh-1', 'refresh-2'],
            array_map(static function (array $request): string {
                parse_str($request[1]['body'], $body);

                return (string) $body['refresh_token'];
            }, $this->requests),
        );
    }

    public function testExpiredLoginRemovesConnection(): void
    {
        $this->connect(expiresIn: 0);
        $this->respondWith(['error' => 'invalid_grant'], 400);

        $this->assertError(SpotifyError::NotConnected, fn () => $this->authorization->accessToken($this->user));
        $this->em->clear();
        self::assertNull($this->em->find(SpotifyConnection::class, $this->user->getId()));
    }

    public function testFailureOfSpotifyKeepsConnection(): void
    {
        $this->connect(expiresIn: 0);
        $this->responses[] = new MockResponse('', ['error' => 'Timeout']);
        $this->respondWith(['error' => 'invalid_client'], 400);

        $this->assertError(SpotifyError::Unavailable, fn () => $this->authorization->accessToken($this->user));
        $this->assertError(SpotifyError::Unavailable, fn () => $this->authorization->accessToken($this->user));
        self::assertNotNull($this->em->find(SpotifyConnection::class, $this->user->getId()));
    }

    public function testDisconnect(): void
    {
        $this->connect();
        $this->authorization->disconnect($this->user);
        $this->authorization->disconnect($this->user);

        $this->assertError(SpotifyError::NotConnected, fn () => $this->authorization->accessToken($this->user));
    }

    public function testNotConfigured(): void
    {
        $this->assertError(SpotifyError::NotConfigured, fn () => $this->authorization(null)->accessToken($this->user));
        $this->assertError(SpotifyError::NotConfigured, fn () => $this->authorization('')->authorizeUrl($this->user));
    }

    /** @param callable(): mixed $action */
    private function assertError(SpotifyError $expected, callable $action): void
    {
        try {
            $action();
        } catch (SpotifyException $exception) {
            self::assertSame($expected, $exception->error);

            return;
        }

        self::fail('Es wurde keine SpotifyException geworfen.');
    }
}
