<?php

namespace App\Controller\Templates;

use App\Controller\BaseApiController;
use App\Entity\Templates\TemplateCategory;
use App\Entity\Templates\TemplateTourType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/template-tours', name: 'template_tour_')]
final class TemplateTourTypeController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager->getRepository(TemplateTourType::class)->findAll(), ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(TemplateTourType $item): JsonResponse
    {
        return $this->jsonResponse($item, ['list', 'details']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var TemplateTourType $item */
            $item = $this->deserializeRequest(TemplateTourType::class, $request);

            $this->entityManager->persist($item);
            $this->entityManager->flush();

            return $this->show($item);
        } catch (BadRequestHttpException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, TemplateTourType $item): JsonResponse
    {
        $this->deserializeRequest(
            TemplateTourType::class,
            $request,
            [AbstractNormalizer::OBJECT_TO_POPULATE => $item],
        );

        $this->entityManager->flush();

        return $this->show($item);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(TemplateTourType $item): JsonResponse
    {
        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }

    #[Route('/{id}/categories', name: 'update_categories', methods: ['PUT'])]
    public function updateCategories(TemplateTourType $item, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $categories = $this->entityManager->getRepository(TemplateCategory::class)->findBy(['id' => $data['categoryIds']]);

        foreach ($item->getTemplateCategories() as $templateCategory) {
            $item->removeTemplateCategory($templateCategory);
        }

        foreach ($categories as $category) {
            $item->addTemplateCategory($category);
        }

        $this->entityManager->flush();

        return $this->jsonResponse($item->getTemplateCategories(), ['list']);
    }
}
