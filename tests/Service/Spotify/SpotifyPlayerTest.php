<?php

namespace App\Tests\Service\Spotify;

use Psr\Log\NullLogger;
use App\Controller\Spotify\SpotifyController;
use Symfony\Component\HttpFoundation\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class SpotifyPlayerTest extends SpotifyTestCase
{
    public function testTrack(): void
    {
        $this->connect();
        $this->respondWith([
            'is_playing' => true,
            'progress_ms' => 1000,
            'device' => ['id' => 'd1', 'name' => 'Wohnzimmer', 'volume_percent' => 40, 'supports_volume' => true],
            'item' => [
                'id' => 't1',
                'name' => 'Titel',
                'duration_ms' => 200000,
                'artists' => [['name' => 'A'], ['name' => 'B']],
                'album' => ['name' => 'Album', 'images' => [['url' => 'https://i.scdn.co/1'], ['url' => 'https://i.scdn.co/2']]],
            ],
        ]);

        self::assertSame(['connected' => true, 'player' => [
            'trackId' => 't1',
            'title' => 'Titel',
            'artist' => 'A, B',
            'album' => 'Album',
            'imageUrl' => 'https://i.scdn.co/1',
            'isPlaying' => true,
            'progressMs' => 1000,
            'durationMs' => 200000,
            'device' => ['id' => 'd1', 'name' => 'Wohnzimmer', 'volume' => 40, 'supportsVolume' => true],
        ]], $this->json($this->controller()->player()));
        self::assertContains('Authorization: Bearer access-1', $this->requests[0][1]['headers']);
    }

    public function testEpisodeAndAdvertisement(): void
    {
        $this->connect();
        $this->respondWith(['is_playing' => true, 'item' => ['id' => 'e1', 'name' => 'Folge', 'images' => [['url' => 'x']], 'show' => ['name' => 'Podcast']]]);
        $this->respondWith(['is_playing' => true, 'item' => null, 'device' => ['id' => null, 'name' => 'TV', 'volume_percent' => null]]);

        $episode = $this->player->state($this->user);
        self::assertSame(['Folge', null, 'Podcast', 'x'], [$episode['title'], $episode['artist'], $episode['album'], $episode['imageUrl']]);

        $advertisement = $this->player->state($this->user);
        self::assertNull($advertisement['title']);
        self::assertSame(['id' => null, 'name' => 'TV', 'volume' => null, 'supportsVolume' => false], $advertisement['device']);
    }

    public function testNothingPlayingAndNotConnected(): void
    {
        self::assertSame(['connected' => false, 'player' => null], $this->json($this->controller()->player()));

        $this->connect();
        $this->responses[] = new MockResponse('', ['http_code' => 204]);
        self::assertSame(['connected' => true, 'player' => null], $this->json($this->controller()->player()));
    }

    public function testDevicesHidesUncontrollableOnes(): void
    {
        $this->connect();
        $this->respondWith(['devices' => [
            ['id' => 'd1', 'name' => 'PC', 'is_restricted' => false],
            ['id' => 'd2', 'name' => 'Fremd', 'is_restricted' => true],
            ['id' => null, 'name' => 'Ohne ID', 'is_restricted' => false],
        ]]);

        self::assertSame([['id' => 'd1', 'name' => 'PC']], $this->json($this->controller()->devices()));
    }

    /** @param array<string, mixed> $body */
    #[DataProvider('commands')]
    public function testCommands(array $body, string $expectedRequest, string $expectedBody = ''): void
    {
        $this->connect();
        $this->responses[] = new MockResponse('kein JSON', ['http_code' => 200]);

        self::assertSame(204, $this->command($body)->getStatusCode());
        self::assertSame($expectedRequest, str_replace('https://api.spotify.com/v1/me/player', '', $this->requests[0][0]));
        self::assertSame($expectedBody, $this->requests[0][1]['body'] ?? '');

        if ('' === $expectedBody) {
            self::assertContains('Content-Length: 0', $this->requests[0][1]['headers']);
        }
    }

    /** @return iterable<array{0: array<string, mixed>, 1: string, 2?: string}> */
    public static function commands(): iterable
    {
        yield [['action' => 'play'], 'PUT /play'];
        yield [['action' => 'pause'], 'PUT /pause'];
        yield [['action' => 'next'], 'POST /next'];
        yield [['action' => 'previous'], 'POST /previous'];
        yield [['action' => 'volume', 'volume' => 0], 'PUT /volume?volume_percent=0'];
        yield [['action' => 'seek', 'positionMs' => 61000], 'PUT /seek?position_ms=61000'];
        yield [['action' => 'device', 'deviceId' => 'd1'], 'PUT ', '{"device_ids":["d1"]}'];
    }

    /** @param array<string, mixed> $body */
    #[DataProvider('invalidCommands')]
    public function testInvalidCommands(array $body): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->command($body);
    }

    /** @return iterable<array{array<string, mixed>}> */
    public static function invalidCommands(): iterable
    {
        yield [[]];
        yield [['action' => 'delete']];
        yield [['action' => 'volume', 'volume' => 101]];
        yield [['action' => 'volume']];
        yield [['action' => 'seek', 'positionMs' => -1]];
        yield [['action' => 'device', 'deviceId' => ['x']]];
    }

    #[DataProvider('failures')]
    public function testFailures(string $action, int $spotifyStatus, int $status, string $code): void
    {
        $this->connect();
        $this->respondWith(['error' => ['status' => $spotifyStatus, 'message' => 'x']], $spotifyStatus);

        $response = '' === $action ? $this->controller()->player() : $this->command(['action' => $action]);

        self::assertSame($status, $response->getStatusCode());
        self::assertSame($code, $this->json($response)['code']);
    }

    /** @return iterable<array{string, int, int, string}> */
    public static function failures(): iterable
    {
        yield ['', 403, 403, 'forbidden'];
        yield ['', 500, 502, 'unavailable'];
        yield ['play', 404, 409, 'no_active_device'];
        yield ['next', 403, 409, 'command_rejected'];
    }

    public function testUnreachableDevice(): void
    {
        $this->connect();
        $this->respondWith(['error' => ['status' => 404, 'message' => 'Device not found']], 404);

        $response = $this->command(['action' => 'device', 'deviceId' => 'd1']);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame('device_not_found', $this->json($response)['code']);
    }

    public function testRejectedTokenIsRefreshedOnce(): void
    {
        $this->connect();
        $this->respondWith([], 401);
        $this->respondWith(['access_token' => 'access-2', 'expires_in' => 3600]);
        $this->responses[] = new MockResponse('', ['http_code' => 204]);

        self::assertNull($this->player->state($this->user));
        self::assertContains('Authorization: Bearer access-2', $this->requests[2][1]['headers']);
    }

    public function testRateLimitStopsFurtherRequests(): void
    {
        $this->connect();
        $this->responses[] = new MockResponse('{"error":{"reason":"QUOTA_EXCEEDED"}}', ['http_code' => 429, 'response_headers' => ['Retry-After' => '120']]);

        $first = $this->controller()->player();
        $second = $this->command(['action' => 'play']);

        self::assertSame([429, '120'], [$first->getStatusCode(), $first->headers->get('Retry-After')]);
        self::assertSame(429, $second->getStatusCode());
        self::assertGreaterThan(100, $this->json($second)['retryAfter']);
        self::assertCount(1, $this->requests);
    }

    /** @param array<string, mixed> $body */
    private function command(array $body): JsonResponse
    {
        return $this->controller()->command(Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: (string) json_encode($body)));
    }

    private function controller(): SpotifyController
    {
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->user, 'api', $this->user->getRoles()));
        $controller = new SpotifyController($this->authorization, $this->player, new NullLogger());
        $controller->setContainer(self::getContainer());

        return $controller;
    }

    /** @return array<mixed> */
    private function json(JsonResponse $response): array
    {
        return json_decode((string) $response->getContent(), true);
    }
}
