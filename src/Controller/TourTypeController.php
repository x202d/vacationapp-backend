<?php

namespace App\Controller;

use App\Entity\TourType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route('/api/tour-types', name: 'tour_type_')]
final class TourTypeController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(TourType::class)
                ->findAll(),
            ['list'],
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(TourType $tourType): JsonResponse
    {
        return $this->jsonResponse($tourType, ['list', 'details']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var TourType $tourType */
            $tourType = $this->deserializeRequest(
                TourType::class,
                $request,
            );

            $this->entityManager->persist($tourType);
            $this->entityManager->flush();

            return $this->show($tourType);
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
        TourType $tourType,
    ): JsonResponse {
        $this->deserializeRequest(
            TourType::class,
            $request,
            [
                AbstractNormalizer::OBJECT_TO_POPULATE => $tourType,
            ],
        );

        $this->entityManager->flush();

        return $this->show($tourType);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(TourType $tourType): JsonResponse
    {
        $this->entityManager->remove($tourType);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
