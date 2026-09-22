<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\EventCategory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/event-categories', name: 'event_category_')]
final class EventCategoryController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(EventCategory::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(EventCategory $eventCategory): JsonResponse
    {
        return $this->jsonResponse(
            $eventCategory,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $eventCategory = $this->deserializeRequestWithRelations(
                EventCategory::class,
                $request,
                [
                    'event' => Event::class,
                ],
            );
        } catch (BadRequestHttpException $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                400,
            );
        }

        $this->entityManager->persist($eventCategory);
        $this->entityManager->flush();

        return $this->show($eventCategory);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        EventCategory $eventCategory,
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

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(EventCategory $eventCategory): JsonResponse
    {
        $this->entityManager->remove($eventCategory);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
