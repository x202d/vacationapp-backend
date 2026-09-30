<?php

namespace App\Controller\Templates;

use App\Controller\BaseApiController;
use App\Entity\Templates\TemplateItem;
use App\Entity\Templates\TemplateCategory;
use App\Entity\Templates\TemplateTourType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/template-categories', name: 'template_category_')]
final class TemplateCategoryController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(TemplateCategory::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(
        TemplateCategory $templateCategory,
    ): JsonResponse {
        return $this->jsonResponse(
            $templateCategory,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var TemplateCategory $templateCategory */
            $templateCategory = $this->deserializeRequestWithRelations(
                TemplateCategory::class,
                $request,
                [
                    'tourType' => TemplateTourType::class,
                ],
            );

            $this->entityManager->persist($templateCategory);
            $this->entityManager->flush();

            return $this->show($templateCategory);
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
        TemplateCategory $templateCategory,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            TemplateCategory::class,
            $request,
            [
                'tourType' => TemplateTourType::class,
            ],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $templateCategory,
            ],
        );

        $this->entityManager->flush();

        return $this->show($templateCategory);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(
        TemplateCategory $templateCategory,
    ): JsonResponse {
        $this->entityManager->remove($templateCategory);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }

    #[Route('/{id}/items', name: 'update_items', methods: ['PUT', 'PATCH'])]
    public function updateCategories(TemplateCategory $item, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $items = $this->entityManager->getRepository(TemplateItem::class)->findBy(['id' => $data['itemIds']]);

        foreach ($item->getItems() as $catItem) {
            $item->removeItem($catItem);
        }

        foreach ($items as $newItem) {
            $item->addItem($newItem);
        }

        $this->entityManager->flush();

        return $this->jsonResponse($item->getItems(), ['list']);
    }
}
