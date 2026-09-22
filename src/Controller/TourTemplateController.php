<?php

namespace App\Controller;

use App\Entity\Item;
use App\Entity\TourTemplate;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route('/api/tour_templates', name: 'tourtemplates_')]
final class TourTemplateController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager->getRepository(TourTemplate::class)->findAll(), ['list']
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(TourTemplate $item): JsonResponse
    {
        return $this->jsonResponse($item, ['list', 'details']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $item = $this->deserializeRequest(TourTemplate::class, $request);
        } catch (BadRequestHttpException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $this->show($item);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, TourTemplate $item): JsonResponse
    {
        $this->deserializeRequest(
            TourTemplate::class,
            $request,
            [AbstractNormalizer::OBJECT_TO_POPULATE => $item]
        );

        $this->entityManager->flush();

        return $this->show($item);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(TourTemplate $item): JsonResponse
    {
        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
