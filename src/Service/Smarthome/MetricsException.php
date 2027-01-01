<?php

namespace App\Service\Smarthome;

use Throwable;
use RuntimeException;

final class MetricsException extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly bool $notConfigured,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self('Die Metrics-API ist nicht konfiguriert.', true);
    }

    public static function unavailable(string $reason, ?Throwable $previous = null): self
    {
        return new self('Die Metrics-API ist nicht verfügbar: '.$reason, false, $previous);
    }
}
