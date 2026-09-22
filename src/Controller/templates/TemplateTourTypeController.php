<?php

namespace App\Controller\templates;

use App\Controller\BaseApiController;
use App\Entity\templates\TemplateTourType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/tour_templates', name: 'tourtemplates_')]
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
            $item = $this->deserializeRequest(TemplateTourType::class, $request);
        } catch (BadRequestHttpException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $this->show($item);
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
}
