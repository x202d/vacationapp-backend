<?php

namespace App\Service\Spotify;

use Throwable;
use RuntimeException;

final class SpotifyException extends RuntimeException
{
    public function __construct(
        public readonly SpotifyError $error,
        string $message = '',
        public readonly ?int $retryAfter = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct('' === $message ? $error->value : $message, 0, $previous);
    }
}
