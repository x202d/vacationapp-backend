<?php

namespace App\Entity\Spotify;

use DateTimeImmutable;
use App\Entity\Security\User;
use Doctrine\ORM\Mapping as ORM;

/** Verbindung eines Benutzers zu seinem Spotify-Konto. Beide Tokens sind verschlüsselt (siehe TokenCipher). */
#[ORM\Entity]
class SpotifyConnection
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'refresh_token', type: 'text')]
    private string $refreshToken;

    #[ORM\Column(name: 'access_token', type: 'text')]
    private string $accessToken;

    #[ORM\Column(name: 'access_token_expires_at', type: 'datetime_immutable')]
    private DateTimeImmutable $accessTokenExpiresAt;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getRefreshToken(): string
    {
        return $this->refreshToken;
    }

    public function setRefreshToken(string $refreshToken): void
    {
        $this->refreshToken = $refreshToken;
    }

    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    public function setAccessToken(string $accessToken, DateTimeImmutable $expiresAt): void
    {
        $this->accessToken = $accessToken;
        $this->accessTokenExpiresAt = $expiresAt;
    }

    public function isAccessTokenExpired(): bool
    {
        return $this->accessTokenExpiresAt <= new DateTimeImmutable();
    }
}
