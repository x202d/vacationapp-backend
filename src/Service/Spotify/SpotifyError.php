<?php

namespace App\Service\Spotify;

/** Der Wert steht als "code" in der Antwort, damit das Frontend eine passende Meldung zeigen kann. */
enum SpotifyError: string
{
    case NotConfigured = 'not_configured';

    case NotConnected = 'not_connected';

    /** Die Anmeldung wurde für einen anderen Benutzer gestartet, ist abgelaufen oder wurde abgelehnt. */
    case AuthorizationFailed = 'authorization_failed';

    /** Konto ohne Premium oder in der Spotify-App nicht freigeschaltet */
    case Forbidden = 'forbidden';

    /** Das Gerät oder der laufende Titel erlaubt diesen Befehl nicht. */
    case CommandRejected = 'command_rejected';

    case NoActiveDevice = 'no_active_device';

    /** Das gewählte Gerät ist ausgeschaltet oder nicht mehr mit Spotify verbunden. */
    case DeviceNotFound = 'device_not_found';

    case RateLimited = 'rate_limited';

    case Unavailable = 'unavailable';

    /** Nie 401, sonst sähe es wie ein abgelaufener Login in dieser Anwendung aus. */
    public function statusCode(): int
    {
        return match ($this) {
            self::NotConfigured => 503,
            self::AuthorizationFailed => 400,
            self::Forbidden => 403,
            self::NotConnected, self::CommandRejected, self::NoActiveDevice, self::DeviceNotFound => 409,
            self::RateLimited => 429,
            self::Unavailable => 502,
        };
    }
}
