<?php

namespace App\Controller\Events;

use App\Entity\Events\Event;
use App\Entity\Events\EventCategory;
use App\Controller\BaseApiController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/events/{id}/categories', name: 'event_category_')]
final class EventCategoryController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Event $event): JsonResponse
    {
        return $this->jsonResponse(
            $event->getCategories(),
            ['list'],
        );
    }

    #[Route('/{categoryId}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['categoryId' => 'id'])] EventCategory $eventCategory): JsonResponse
    {
        return $this->jsonResponse(
            $eventCategory,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, Event $event): JsonResponse
    {
        try {
            /** @var EventCategory $eventCategory */
            $eventCategory = $this->deserializeRequestWithRelations(
                EventCategory::class,
                $request,
                [
                    'event' => Event::class,
                ],
            );
            $event->addCategory($eventCategory);
            $this->entityManager->persist($eventCategory);
            $this->entityManager->flush();

            return $this->show($eventCategory);
        } catch (BadRequestHttpException $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                400,
            );
        }
    }

    #[Route('/{categoryId}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        #[MapEntity(mapping: ['categoryId' => 'id'])] EventCategory $eventCategory,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            EventCategory::class,
            $request,
            [
                'event' => Event::class,
            ],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $eventCategory,
            ],
        );

        $this->entityManager->flush();

        return $this->show($eventCategory);
    }

    #[Route('/{categoryId}', name: 'delete', methods: ['DELETE'])]
    public function delete(#[MapEntity(mapping: ['categoryId' => 'id'])] EventCategory $eventCategory): JsonResponse
    {
        $this->entityManager->remove($eventCategory);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
