<?php

namespace App\Controller\Templates;

use App\Controller\BaseApiController;
use App\Entity\Templates\TemplateItem;
use App\Entity\Templates\TemplateCategory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/template-items', name: 'template_item_')]
final class TemplateItemController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(TemplateItem::class)
                ->findBy([], ['title' => 'ASC']),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(TemplateItem $templateItem): JsonResponse
    {
        return $this->jsonResponse(
            $templateItem,
            ['list', 'details'],
        );
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var TemplateItem $templateItem */
            $templateItem = $this->deserializeRequestWithRelations(
                TemplateItem::class,
                $request,
                [
                    'category' => TemplateCategory::class,
                ],
            );

            $this->entityManager->persist($templateItem);
            $this->entityManager->flush();

            return $this->show($templateItem);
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
        TemplateItem $templateItem,
    ): JsonResponse {
        $this->deserializeRequestWithRelations(
            TemplateItem::class,
            $request,
            [
                'category' => TemplateCategory::class,
            ],
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $templateItem,
            ],
        );

        $this->entityManager->flush();

        return $this->show($templateItem);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(TemplateItem $templateItem): JsonResponse
    {
        $this->entityManager->remove($templateItem);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
