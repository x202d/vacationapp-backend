<?php

namespace App\Controller\events;

use App\Entity\events\EventItem;
use App\Controller\BaseApiController;
use App\Entity\events\EventItemStatus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/event-item-statuses', name: 'event_item_status_')]
final class EventItemStatusController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(EventItemStatus::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(
        EventItemStatus $eventItemStatus,
    ): JsonResponse {
        return $this->jsonResponse(
            $eventItemStatus,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var EventItemStatus $eventItemStatus */
            $eventItemStatus = $this->deserializeRequestWithRelations(
                EventItemStatus::class,
                $request,
                [
                    'eventItem' => EventItem::class,
                ],
            );

            $this->entityManager->persist($eventItemStatus);
            $this->entityManager->flush();

            return $this->show($eventItemStatus);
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
        EventItemStatus $eventItemStatus,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            EventItemStatus::class,
            $request,
            [
                'eventItem' => EventItem::class,
            ],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $eventItemStatus,
            ],
        );

        $this->entityManager->flush();

        return $this->show($eventItemStatus);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(
        EventItemStatus $eventItemStatus,
    ): JsonResponse {
        $this->entityManager->remove($eventItemStatus);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
