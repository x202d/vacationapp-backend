<?php

namespace App\Controller\Spotify;

use Psr\Log\LoggerInterface;
use App\Entity\Security\User;
use App\Service\Spotify\SpotifyError;
use App\Service\Spotify\SpotifyPlayer;
use App\Service\Spotify\SpotifyException;
use App\Service\Spotify\SpotifyAuthorization;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Jeder Benutzer verbindet sein eigenes Spotify-Konto und steuert nur dieses. */
#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/api/spotify', name: 'spotify_')]
final class SpotifyController extends AbstractController
{
    public function __construct(
        private readonly SpotifyAuthorization $authorization,
        private readonly SpotifyPlayer $player,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/player', name: 'player', methods: ['GET'])]
    public function player(): JsonResponse
    {
        return $this->respond(function (User $user): array {
            try {
                return ['connected' => true, 'player' => $this->player->state($user)];
            } catch (SpotifyException $exception) {
                // Noch nicht verbunden ist ein normaler Zustand und kein Fehler.
                return SpotifyError::NotConnected === $exception->error
                    ? ['connected' => false, 'player' => null]
                    : throw $exception;
            }
        });
    }

    #[Route('/devices', name: 'devices', methods: ['GET'])]
    public function devices(): JsonResponse
    {
        return $this->respond(fn (User $user): array => $this->player->devices($user));
    }

    /** Body: { "action": "play|pause|next|previous" }, { "action": "volume", "volume": 40 }, { "action": "seek", "positionMs": 60000 } oder { "action": "device", "deviceId": "…" } */
    #[Route('/command', name: 'command', methods: ['POST'])]
    public function command(Request $request): JsonResponse
    {
        $payload = $request->getPayload()->all();
        $volume = filter_var($payload['volume'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        $positionMs = filter_var($payload['positionMs'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $deviceId = $payload['deviceId'] ?? null;

        return $this->respond(fn (User $user) => match ($payload['action'] ?? null) {
            'play' => $this->player->play($user),
            'pause' => $this->player->pause($user),
            'next' => $this->player->next($user),
            'previous' => $this->player->previous($user),
            'volume' => false === $volume
                ? throw new BadRequestHttpException('Invalid volume.') : $this->player->volume($user, $volume),
            'seek' => false === $positionMs
                ? throw new BadRequestHttpException('Invalid position.') : $this->player->seek($user, $positionMs),
            'device' => is_string($deviceId) && '' !== $deviceId
                ? $this->player->transfer($user, $deviceId)
                : throw new BadRequestHttpException('Invalid device.'),
            default => throw new BadRequestHttpException('Invalid action.'),
        });
    }

    /** Liefert die Adresse, auf der der Benutzer den Zugriff bei Spotify erlaubt. */
    #[Route('/authorize', name: 'authorize', methods: ['POST'])]
    public function authorize(): JsonResponse
    {
        return $this->respond(fn (User $user): array => ['url' => $this->authorization->authorizeUrl($user)]);
    }

    /** Body: { "code": "…", "state": "…" } aus der Weiterleitung von Spotify */
    #[Route('/connection', name: 'connect', methods: ['POST'])]
    public function connect(Request $request): JsonResponse
    {
        $payload = $request->getPayload()->all();
        $code = $payload['code'] ?? null;
        $state = $payload['state'] ?? null;

        if (!is_string($code) || !is_string($state)) {
            throw new BadRequestHttpException('Code and state are required.');
        }

        return $this->respond(function (User $user) use ($code, $state): null {
            $this->authorization->connect($user, $code, $state);

            return null;
        });
    }

    #[Route('/connection', name: 'disconnect', methods: ['DELETE'])]
    public function disconnect(): JsonResponse
    {
        return $this->respond(function (User $user): null {
            $this->authorization->disconnect($user);

            return null;
        });
    }

    /** @param callable(User): (array<mixed>|null) $action */
    private function respond(callable $action): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        try {
            $data = $action($user);
        } catch (SpotifyException $exception) {
            if (in_array($exception->error, [SpotifyError::Unavailable, SpotifyError::Forbidden, SpotifyError::RateLimited], true)) {
                $this->logger->warning($exception->getMessage(), ['exception' => $exception]);
            }

            return $this->json(
                ['code' => $exception->error->value, 'retryAfter' => $exception->retryAfter],
                $exception->error->statusCode(),
                null === $exception->retryAfter ? [] : ['Retry-After' => (string) $exception->retryAfter],
            );
        }

        return null === $data ? new JsonResponse(null, 204) : $this->json($data);
    }
}
