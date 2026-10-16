<?php

namespace App\Controller\Security;

use App\Entity\Security\User;
use App\Controller\BaseApiController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Route('/api/users', name: 'user_')]
final class UserController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->jsonResponse(
            $this->entityManager
                ->getRepository(User::class)
                ->findBy(
                    ['enabled' => true],
                    ['firstName' => 'ASC', 'lastName' => 'ASC'],
                ),
            ['user:read'],
        );
    }
}
