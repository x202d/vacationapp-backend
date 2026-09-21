<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Item;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/items', name: 'item_')]
final class ItemController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager->getRepository(Item::class)->findAll(), ['list']
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Item $item): JsonResponse
    {
        return $this->jsonResponse($item, ['list', 'details']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $item = $this->deserializeRequest(Item::class, $request);
        } catch (BadRequestHttpException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }

        $category = $this->entityManager->getRepository(Category::class)->findOneBy(['id' => $item->getCategory()->getId()]);

        if ($category === null) {
            return $this->json([
                'error' => 'Category not found.',
                'id' => $item->getCategory()->getId(),
            ], 400);
        }
        $item->setCategory($category);

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $this->show($item);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Item $item): JsonResponse
    {
        $data = $this->serializer->deserialize($request->getContent(), 'array', 'json');

        if (array_key_exists('name', $data)) {
            $item->setName(trim((string) $data['name']));
        }

        if (array_key_exists('description', $data)) {
            $item->setDescription($data['description']);
        }

        if (array_key_exists('amount', $data)) {
            $item->setAmount((string) $data['amount']);
        }

        if (array_key_exists('categoryId', $data) || array_key_exists('category_id', $data)) {
            $categoryId = (int) ($data['categoryId'] ?? $data['category_id']);

            if ($categoryId <= 0) {
                return $this->json(['error' => 'Category is required'], 400);
            }

            $category = $this->entityManager->getRepository(Category::class)->find($categoryId);

            if (!$category) {
                return $this->json(['error' => 'Category not found'], 404);
            }

            $item->setCategory($category);
        }

        $this->validateEntity($item);
        $this->entityManager->flush();

        return $this->show($item);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Item $item): JsonResponse
    {
        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
