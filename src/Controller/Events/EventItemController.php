<?php

namespace App\Controller\Events;

use JsonException;
use App\Entity\Security\User;
use App\Entity\Events\EventItem;
use App\Entity\Events\EventCategory;
use App\Controller\BaseApiController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/events/{id}/categories/{categoryId}/items', name: 'event_item_')]
final class EventItemController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(#[MapEntity(mapping: ['categoryId' => 'id'])] EventCategory $eventCategory): JsonResponse
    {
        return $this->jsonResponse(
            $eventCategory->getItems(),
            ['list'],
        );
    }

    #[Route('/{itemId}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['itemId' => 'id'])] EventItem $eventItem): JsonResponse
    {
        return $this->jsonResponse(
            $eventItem,
            ['list', 'details'],
        );
    }

    /**
     * @throws JsonException
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, #[MapEntity(mapping: ['categoryId' => 'id'])] EventCategory $eventCategory): JsonResponse
    {
        try {
            /** @var EventItem $eventItem */
            $eventItem = $this->deserializeRequestWithRelations(
                EventItem::class,
                $request,
                ['eventCategory' => EventCategory::class],
                [AbstractNormalizer::IGNORED_ATTRIBUTES => ['responsibles']],
            );

            $eventCategory->addItem($eventItem);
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

    /**
     * @throws JsonException
     */
    #[Route('/{itemId}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(
        Request $request,
        #[MapEntity(mapping: ['itemId' => 'id'])] EventItem $eventItem,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            EventItem::class,
            $request,
            ['eventCategory' => EventCategory::class],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $eventItem,
                AbstractNormalizer::IGNORED_ATTRIBUTES => ['responsibles'],
            ],
        );

        $this->entityManager->flush();

        return $this->show($eventItem);
    }

    #[Route('/{itemId}/responsibles', name: 'set_responsibles', methods: ['PUT'])]
    public function setResponsibles(
        Request $request,
        #[MapEntity(mapping: ['itemId' => 'id'])] EventItem $eventItem,
    ): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->json(['error' => 'Invalid JSON.'], 400);
        }

        $userIds = is_array($data) ? ($data['userIds'] ?? null) : null;

        if (
            !is_array($userIds)
            || [] !== array_filter($userIds, static fn ($id) => !is_string($id) || '' === $id)
        ) {
            return $this->json(['error' => '"userIds" must be an array of UUID strings.'], 400);
        }

        $userIds = array_values(array_unique($userIds));

        /** @var list<User> $users */
        $users = [] === $userIds
            ? []
            : $this->entityManager->getRepository(User::class)->findBy(['id' => $userIds]);

        if (count($users) !== count($userIds)) {
            return $this->json(['error' => 'One or more users were not found.'], 400);
        }

        $wanted = [];
        foreach ($users as $user) {
            $wanted[$user->getId()->toRfc4122()] = $user;
        }

        foreach ($eventItem->getResponsibles()->toArray() as $current) {
            if (!isset($wanted[$current->getId()->toRfc4122()])) {
                $eventItem->removeResponsible($current);
            }
        }

        foreach ($wanted as $user) {
            $eventItem->addResponsible($user);
        }

        $this->entityManager->flush();

        return $this->show($eventItem);
    }

    #[Route('/{itemId}', name: 'delete', methods: ['DELETE'])]
    public function delete(#[MapEntity(mapping: ['itemId' => 'id'])] EventItem $eventItem): JsonResponse
    {
        $this->entityManager->remove($eventItem);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
