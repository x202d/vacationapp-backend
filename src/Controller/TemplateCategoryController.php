<?php

namespace App\Controller;

use App\Entity\TemplateCategory;
use App\Entity\TourType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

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
                    'tourType' => TourType::class,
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
                'tourType' => TourType::class,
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
}
