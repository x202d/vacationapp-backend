<?php

namespace App\Controller\events;

use App\Entity\events\Event;
use App\Controller\BaseApiController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/events', name: 'event_')]
final class EventController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(Event::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Event $event): JsonResponse
    {
        return $this->jsonResponse(
            $event,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var Event $event */
            $event = $this->deserializeRequest(
                Event::class,
                $request,
            );

            $this->entityManager->persist($event);
            $this->entityManager->flush();

            return $this->show($event);
        } catch (BadRequestHttpException $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                400,
            );
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        Event $event,
    ): JsonResponse {
        $this->deserializeRequest(
            Event::class,
            $request,
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $event,
            ],
        );

        $this->entityManager->flush();

        return $this->show($event);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Event $event): JsonResponse
    {
        $this->entityManager->remove($event);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
