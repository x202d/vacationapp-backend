<?php

namespace App\Controller\events;

use App\Entity\events\EventItem;
use App\Entity\events\EventCategory;
use App\Controller\BaseApiController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/event-items', name: 'event_item_')]
final class EventItemController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(EventItem::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(EventItem $eventItem): JsonResponse
    {
        return $this->jsonResponse(
            $eventItem,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var EventItem $eventItem */
            $eventItem = $this->deserializeRequestWithRelations(
                EventItem::class,
                $request,
                [
                    'eventCategory' => EventCategory::class,
                ],
            );

            $this->entityManager->persist($eventItem);
            $this->entityManager->flush();

            return $this->show($eventItem);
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
        EventItem $eventItem,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            EventItem::class,
            $request,
            [
                'eventCategory' => EventCategory::class,
            ],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $eventItem,
            ],
        );

        $this->entityManager->flush();

        return $this->show($eventItem);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(EventItem $eventItem): JsonResponse
    {
        $this->entityManager->remove($eventItem);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
