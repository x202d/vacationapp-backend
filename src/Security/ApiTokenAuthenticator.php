<?php

namespace App\Security;

use App\Entity\Security\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class ApiTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        $authorization = $request->headers->get('Authorization');

        return null !== $authorization
            && str_starts_with($authorization, 'Bearer ');
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        $authorization = $request->headers->get('Authorization');

        if (null === $authorization) {
            throw new AuthenticationException('Missing authorization header.');
        }

        $token = trim(substr($authorization, 7));

        if ('' === $token) {
            throw new AuthenticationException('Missing bearer token.');
        }

        $tokenHash = hash('sha256', $token);

        /** @var ApiToken|null $apiToken */
        $apiToken = $this->entityManager
            ->getRepository(ApiToken::class)
            ->findOneBy([
                'tokenHash' => $tokenHash,
            ]);

        if (null === $apiToken) {
            throw new AuthenticationException('Invalid token.');
        }

        if ($apiToken->isRevoked()) {
            throw new AuthenticationException('Token has been revoked.');
        }

        if ($apiToken->isExpired()) {
            throw new AuthenticationException('Token has expired.');
        }

        $user = $apiToken->getUser();

        if (!$user->isEnabled()) {
            throw new AuthenticationException('User account is disabled.');
        }

        $request->attributes->set('api_token', $apiToken);

        return new SelfValidatingPassport(
            new UserBadge($user->getUserIdentifier()),
        );
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName,
    ): ?Response {
        return null;
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception,
    ): Response {
        return new JsonResponse(
            [
                'message' => 'Authentication failed.',
            ],
            Response::HTTP_UNAUTHORIZED,
        );
    }
}
