<?php

namespace App\Tests\Service\Spotify;

use Closure;
use Psr\Log\NullLogger;
use App\Entity\Security\User;
use App\Service\Spotify\TokenCipher;
use App\Service\Spotify\SpotifyPlayer;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\Spotify\SpotifyAuthorization;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

abstract class SpotifyTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;

    protected User $user;

    /** @var list<array{string, array<string, mixed>}> "METHODE URL" und Optionen */
    protected array $requests = [];

    /** @var list<MockResponse> */
    protected array $responses = [];

    protected SpotifyAuthorization $authorization;

    protected SpotifyPlayer $player;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->user = $this->createUser('spotify-test');
        $this->authorization = $this->authorization('client');
        $this->player = new SpotifyPlayer($this->http(), $this->authorization, new ArrayAdapter());
    }

    protected function tearDown(): void
    {
        foreach ($this->em->getRepository(User::class)->findAll() as $user) {
            $this->em->remove($user);
        }

        $this->em->flush();

        parent::tearDown();
    }

    protected function authorization(?string $clientId): SpotifyAuthorization
    {
        return new SpotifyAuthorization(
            $this->http(),
            $this->em,
            new TokenCipher('geheim'),
            new NullLogger(),
            'geheim',
            'http://localhost:5173/',
            $clientId,
            'client-secret',
        );
    }

    protected function createUser(string $name): User
    {
        $user = new User()->setUsername($name)->setPassword('x');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /** @param array<string, mixed> $data */
    protected function respondWith(array $data, int $status = 200): void
    {
        $this->responses[] = new MockResponse((string) json_encode($data), ['http_code' => $status]);
    }

    /** Verbindet den Benutzer und vergisst die Anfrage dafür wieder. */
    protected function connect(int $expiresIn = 3600): void
    {
        $this->respondWith(['access_token' => 'access-1', 'refresh_token' => 'refresh-1', 'expires_in' => $expiresIn]);
        $this->authorization->connect($this->user, 'code', $this->state($this->user));
        $this->requests = [];
    }

    protected function state(User $user): string
    {
        parse_str((string) parse_url($this->authorization->authorizeUrl($user), PHP_URL_QUERY), $query);

        return (string) $query['state'];
    }

    private function http(): MockHttpClient
    {
        return new MockHttpClient(Closure::fromCallable(function (string $method, string $url, array $options): MockResponse {
            $this->requests[] = [$method.' '.$url, $options];

            return array_shift($this->responses) ?? self::fail('Unerwartete Anfrage: '.$method.' '.$url);
        }));
    }
}
