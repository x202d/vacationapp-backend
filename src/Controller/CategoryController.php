<?php

namespace App\Controller;

use App\Entity\Category;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[Route('/api/categories', name: 'category_')]
final class CategoryController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager->getRepository(Category::class)->findAll(), ['list']
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Category $category): JsonResponse
    {
        return $this->jsonResponse($category, ['list', 'details']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $category = $this->deserializeRequest(Category::class, $request);
        } catch (BadRequestHttpException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }

        $this->entityManager->persist($category);
        $this->entityManager->flush();

        return $this->show($category);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $this->serializer->deserialize($request->getContent(), 'array', 'json');

        if (array_key_exists('name', $data)) {
            $category->setName(trim((string) $data['name']));
        }

        if (array_key_exists('description', $data)) {
            $category->setDescription($data['description']);
        }

        $this->validateEntity($category);
        $this->entityManager->flush();

        return $this->show($category);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Category $category): JsonResponse
    {

        $this->entityManager->remove($category);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
