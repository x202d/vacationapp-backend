<?php

namespace App\Controller\Events;

use JsonException;
use App\Entity\Events\Event;
use App\Entity\Security\User;
use App\Controller\BaseApiController;
use App\DTO\Events\CreateEventRequest;
use App\Entity\Templates\TemplateItem;
use App\Entity\Templates\TemplateCategory;
use App\Entity\Templates\TemplateTourType;
use App\Service\Mail\EventNotifierService;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\Common\Collections\ArrayCollection;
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
                ->findBy([], ['id' => 'DESC']),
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
        } catch (BadRequestHttpException|JsonException $exception) {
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
        try {
            $this->deserializeRequest(
                Event::class,
                $request,
                [
                    AbstractNormalizer::OBJECT_TO_POPULATE => $event,
                ],
            );
        } catch (JsonException $e) {
            return $this->json(
                ['error' => $e->getMessage()],
                400,
            );
        }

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

    #[Route('/create-from-wizard', name: 'create_from_wizard', methods: ['POST'])]
    public function createFromWizard(Request $request, EventNotifierService $notifier): JsonResponse
    {
        $em = $this->entityManager;
        /* @var CreateEventRequest $data */
        try {
            $data = $this->deserializeRequest(
                CreateEventRequest::class,
                $request,
            );
        } catch (JsonException $e) {
            return $this->json(
                ['error' => $e->getMessage()],
                400,
            );
        }
        /**
         * load tour from db.
         *
         * @var ?TemplateTourType $loadedTour
         */
        $loadedTour = $em->getRepository(TemplateTourType::class)->findOneBy(['id' => $data->tourTypeId]);
        if (!is_object($loadedTour)) {
            throw new BadRequestHttpException('Invalid tour template');
        }
        /**
         * filter category ids and load categories from db.
         *
         * @var array<string> $categoryIds
         */
        $categoryIds = array_map(static fn ($category) => $category->categoryId, $data->categories);
        /**
         * @var Collection<int, TemplateCategory> $loadedCategories
         */
        $loadedCategories = new ArrayCollection($em->getRepository(TemplateCategory::class)->findBy(['id' => $categoryIds]));

        /**
         * filter categorie ids and load categories from db.
         */
        $itemsIdsToLoad = [];
        // iterate over all provided categories from DTO
        foreach ($data->categories as $category) {
            // read all itemIds from every categor
            foreach ($category->itemIds as $itemId) {
                // if the id of Item is currently not inside, add it to list
                if (!isset($itemsIdsToLoad[$itemId])) {
                    $itemsIdsToLoad[$itemId] = $itemId;
                }
            }
        }
        // now we have an array with all ids (unique) and load them from database
        /**
         * @var Collection<int, TemplateItem> $loadedItems
         */
        $loadedItems = new ArrayCollection($em->getRepository(TemplateItem::class)->findBy(['id' => $itemsIdsToLoad]));

        // create Event entity tree
        $event = $loadedTour->createEvent();
        // check here, so that no duplicates are available in event
        $itemsAlreadyAdded = [];
        foreach ($data->categories as $category) {
            /**
             * @var TemplateCategory $categoryFromDB
             */
            $categoryFromDB = $loadedCategories->filter(fn ($cat) => $cat->getId() == $category->categoryId)->first();
            $newCategory = $categoryFromDB->createEventCategory($event);

            // read all itemIds from every category
            foreach ($category->itemIds as $itemId) {
                if (isset($itemsAlreadyAdded[$itemId])) {
                    continue;
                }
                $itemsAlreadyAdded[$itemId] = $itemId;

                /**
                 * @var TemplateItem $itemFromDB
                 */
                $itemFromDB = $loadedItems->filter(fn ($item) => $item->getId() == $itemId)->first();
                $itemFromDB->createEventItem($newCategory);
            }
        }
        /** @var User $user */
        $user = $this->getUser();
        $event->setUser($user);
        $em->persist($event);
        $em->flush();

        $notifier->notifyCreated($event);

        return $this->jsonResponse($event, ['list']);
    }
}
