<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Item;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/items', name: 'item_')]
final class ItemController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $items = $this->entityManager->getRepository(Item::class)->findAll();

        return $this->json(array_map(static fn (Item $item) => [
            'id' => $item->getId(),
            'name' => $item->getName(),
            'description' => $item->getDescription(),
            'amount' => $item->getAmount(),
            'category' => $item->getCategory()?->getId(),
            'createdAt' => $item->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $item->getUpdatedAt()?->format(DATE_ATOM),
        ], $items));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $item = $this->entityManager->getRepository(Item::class)->find($id);

        if (!$item) {
            return $this->json(['error' => 'Item not found'], 404);
        }

        return $this->json([
            'id' => $item->getId(),
            'name' => $item->getName(),
            'description' => $item->getDescription(),
            'amount' => $item->getAmount(),
            'category' => $item->getCategory()?->getId(),
            'createdAt' => $item->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $item->getUpdatedAt()?->format(DATE_ATOM),
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $name = trim((string) ($data['name'] ?? ''));
        $amount = (string) ($data['amount'] ?? '0');
        $categoryId = (int) ($data['categoryId'] ?? $data['category_id'] ?? 0);

        if ($name === '') {
            return $this->json(['error' => 'Item name is required'], 400);
        }

        if ($categoryId <= 0) {
            return $this->json(['error' => 'Category is required'], 400);
        }

        $category = $this->entityManager->getRepository(Category::class)->find($categoryId);

        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }

        $item = new Item($name, $amount, $category, $data['description'] ?? null);

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $this->json([
            'id' => $item->getId(),
            'name' => $item->getName(),
            'description' => $item->getDescription(),
            'amount' => $item->getAmount(),
            'category' => $item->getCategory()?->getId(),
            'createdAt' => $item->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $item->getUpdatedAt()?->format(DATE_ATOM),
        ], 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->entityManager->getRepository(Item::class)->find($id);

        if (!$item) {
            return $this->json(['error' => 'Item not found'], 404);
        }

        $data = json_decode($request->getContent(), true) ?? [];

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

        $this->entityManager->flush();

        return $this->json([
            'id' => $item->getId(),
            'name' => $item->getName(),
            'description' => $item->getDescription(),
            'amount' => $item->getAmount(),
            'category' => $item->getCategory()?->getId(),
            'createdAt' => $item->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $item->getUpdatedAt()?->format(DATE_ATOM),
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $item = $this->entityManager->getRepository(Item::class)->find($id);

        if (!$item) {
            return $this->json(['error' => 'Item not found'], 404);
        }

        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return $this->json(null, 204);
    }
}
