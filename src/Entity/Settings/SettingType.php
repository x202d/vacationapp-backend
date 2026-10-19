<?php

namespace App\Entity\Settings;

use InvalidArgumentException;

enum SettingKey: string
{
    case ReminderDays = 'reminder_days';
    case SendMails = 'send_mails';
    case Layout = 'layout';
    case ItemsPerPage = 'items_per_page';
}

enum SettingType: string
{
    case String = 'string';
    case Text = 'text';
    case Int = 'int';
    case Bool = 'bool';
    case Select = 'select';

    /**
     * Prüft den Eingabewert anhand des Typs und liefert die DB-Darstellung.
     *
     * @param array<string, mixed> $options
     *
     * @throws InvalidArgumentException
     */
    public function normalize(mixed $input, array $options = []): string
    {
        if (!is_scalar($input)) {
            throw new InvalidArgumentException('Scalar value expected.');
        }

        $value = trim((string) $input);

        return match ($this) {
            self::String, self::Text => $value,

            self::Bool => match ($value) {
                '1', 'true' => '1',
                '0', 'false', '' => '0',
                default => throw new InvalidArgumentException('Boolean expected.'),
            },

            self::Int => false === ($int = filter_var($value, FILTER_VALIDATE_INT, [
                'options' => array_filter([
                    'min_range' => $options['min'] ?? null,
                    'max_range' => $options['max'] ?? null,
                ], static fn (?int $limit): bool => null !== $limit),
            ]))
                ? throw new InvalidArgumentException('Invalid integer.') : (string) $int,

            self::Select => in_array($value, $options['choices'] ?? [], true)
                ? $value
                : throw new InvalidArgumentException('Value is not an allowed choice.'),
        };
    }

    /** Wandelt den gespeicherten String in den echten PHP-Typ um. */
    public function cast(string $value): string|int|bool
    {
        return match ($this) {
            self::Int => (int) $value,
            self::Bool => '1' === $value,
            default => $value,
        };
    }
}
