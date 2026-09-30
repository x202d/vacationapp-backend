<?php

namespace App\Controller\Auth;

use JsonException;
use Random\RandomException;
use App\Entity\Security\User;
use App\DTO\Auth\LoginRequest;
use App\Entity\Security\ApiToken;
use App\Controller\BaseApiController;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\Security\ApiTokenService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthController extends BaseApiController
{
    public function __construct(
        EntityManagerInterface $entityManager,
        DenormalizerInterface $serializer,
        ValidatorInterface $validator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ApiTokenService $apiTokenService,
    ) {
        parent::__construct(
            $entityManager,
            $serializer,
            $validator,
        );
    }

    /**
     * @throws RandomException
     * @throws JsonException
     */
    #[Route('/api/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        /** @var LoginRequest $loginRequest */
        $loginRequest = $this->deserializeRequest(
            LoginRequest::class,
            $request,
        );

        /** @var User|null $user */
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy([
                'username' => $loginRequest->username,
            ]);

        if (
            null === $user
            || !$user->isEnabled()
            || !$this->passwordHasher->isPasswordValid(
                $user,
                $loginRequest->password,
            )
        ) {
            return $this->json(
                [
                    'message' => 'Invalid credentials.',
                ],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        if ($user->isTwoFactorEnabled()) {
            return $this->json([
                'requiresTwoFactor' => true,
            ]);
        }

        $token = $this->apiTokenService->createToken($user);

        return $this->json([
            'token' => $token,
            'user' => [
                'id' => $user->getId()?->toRfc4122(),
                'username' => $user->getUserIdentifier(),
                'roles' => $user->getRoles(),
            ],
            'requiresTwoFactor' => false,
        ]);
    }

    #[Route('/api/logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        if (null !== $token) {
            $this->apiTokenService->revokeToken($token);
        }

        return $this->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}
