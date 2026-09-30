<?php

namespace App\Service\Security;

use Exception;
use DateInterval;
use DateTimeImmutable;
use Random\RandomException;
use App\Entity\Security\User;
use App\Entity\Security\ApiToken;
use Doctrine\ORM\EntityManagerInterface;

class ApiTokenService
{
    private const TOKEN_LIFETIME_DAYS = 30;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function createToken(User $user): string
    {
        $plainToken = bin2hex(random_bytes(32));

        $token = new ApiToken();

        $token
            ->setUser($user)
            ->setTokenHash(hash('sha256', $plainToken))
            ->setExpiresAt(
                (new DateTimeImmutable())->add(
                    new DateInterval('P'.self::TOKEN_LIFETIME_DAYS.'D'),
                ),
            );

        $this->entityManager->persist($token);
        $this->entityManager->flush();

        return $plainToken;
    }

    public function revokeToken(ApiToken $token): void
    {
        if ($token->isRevoked()) {
            return;
        }

        $token->setRevokedAt(new DateTimeImmutable());

        $this->entityManager->flush();
    }

    public function revokeAllTokens(User $user): void
    {
        /** @var list<ApiToken> $tokens */
        $tokens = $this->entityManager
            ->getRepository(ApiToken::class)
            ->findBy([
                'user' => $user,
            ]);

        $revokedAt = new DateTimeImmutable();

        foreach ($tokens as $token) {
            if (!$token->isRevoked()) {
                $token->setRevokedAt($revokedAt);
            }
        }

        $this->entityManager->flush();
    }
}
