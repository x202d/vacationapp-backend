<?php

namespace App\Service\Spotify;

use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Verschlüsselt Tokens für die Datenbank. Ändert sich APP_SECRET, sind alte Werte nicht mehr lesbar. */
final readonly class TokenCipher
{
    private const string CIPHER = 'aes-256-gcm';

    private const int IV_LENGTH = 12;

    private const int TAG_LENGTH = 16;

    private string $key;

    public function __construct(
        #[SensitiveParameter]
        #[Autowire('%kernel.secret%')]
        string $secret,
    ) {
        $this->key = hash_hkdf('sha256', $secret, 32, 'spotify-tokens');
    }

    public function encrypt(#[SensitiveParameter] string $token): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $encrypted = openssl_encrypt($token, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);

        return base64_encode($iv.$tag.$encrypted);
    }

    public function decrypt(string $value): ?string
    {
        $data = (string) base64_decode($value, true);

        if (strlen($data) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return null;
        }

        $token = openssl_decrypt(
            substr($data, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            substr($data, 0, self::IV_LENGTH),
            substr($data, self::IV_LENGTH, self::TAG_LENGTH),
        );

        return false === $token ? null : $token;
    }
}
