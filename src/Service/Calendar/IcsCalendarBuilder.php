<?php

namespace App\Service\Calendar;

use DateTimeZone;
use App\Entity\Events\Event;
use DateMalformedStringException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Erzeugt einen iCalendar-Feed (RFC 5545) aus Events.
 * Events sind ganztägig: Das Enddatum der App ist inklusive, DTEND in iCalendar exklusiv.
 */
final readonly class IcsCalendarBuilder
{
    private const string CALENDAR_NAME_DEFAULT = 'Default VacationCalendar';

    public function __construct(
        #[Autowire('%env(APP_FRONTEND_URL)%')]
        private string $frontendUrl,
        #[Autowire('%env(APP_CALENDAR_NAME)%')]
        private ?string $calendarName = null,
    ) {
    }

    /**
     * @param iterable<Event> $events
     *
     * @throws DateMalformedStringException
     */
    public function build(iterable $events): string
    {
        $name = trim($this->calendarName ?? '');

        $name = '' !== $name ? $name : self::CALENDAR_NAME_DEFAULT;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Vacation//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($name),
            // Hinweis für Clients, die ihn beachten (Google ignoriert ihn)
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
        ];

        foreach ($events as $event) {
            array_push($lines, ...$this->eventLines($event));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    /**
     * @return list<string>
     *
     * @throws DateMalformedStringException
     */
    private function eventLines(Event $event): array
    {
        $id = $event->getId();

        if (null === $id) {
            return [];
        }

        $start = $event->getStartDate();

        $last = $event->getEndDate();
        if (null === $last || $last->format('Ymd') < $start->format('Ymd')) {
            $last = $start;
        }

        $end = $last->modify('+1 day');
        $modified = ($event->getUpdatedAt() ?? $event->getCreatedAt())->setTimezone(new DateTimeZone('UTC'));
        $url = sprintf('%s/events/%s', rtrim($this->frontendUrl, '/'), $id->toRfc4122());

        $description = trim(($event->getNotes() ?? '')."\n\n".$url);

        $lines = [
            'BEGIN:VEVENT',
            // Stabile UID: Änderungen aktualisieren den Termin, fehlende Events werden entfernt
            sprintf('UID:%s@vacation', $id->toRfc4122()),
            'DTSTAMP:'.$modified->format('Ymd\THis\Z'),
            'LAST-MODIFIED:'.$modified->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$start->format('Ymd'),
            'DTEND;VALUE=DATE:'.$end->format('Ymd'),
            'SUMMARY:'.$this->escape($event->getEventName()),
        ];

        if (null !== $event->getLocation() && '' !== $event->getLocation()) {
            $lines[] = 'LOCATION:'.$this->escape($event->getLocation());
        }

        $lines[] = 'DESCRIPTION:'.$this->escape($description);
        $lines[] = 'URL:'.$url;
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    private function escape(string $text): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $text,
        );
    }

    /**
     * Zeilen dürfen höchstens 75 Bytes lang sein, Fortsetzungen beginnen mit einem Leerzeichen.
     * mb_strcut schneidet nie mitten in einem UTF-8-Zeichen.
     */
    private function fold(string $line): string
    {
        $folded = '';
        $limit = 75;

        while (strlen($line) > $limit) {
            $chunk = mb_strcut($line, 0, $limit, 'UTF-8');
            $folded .= $chunk."\r\n ";
            $line = substr($line, strlen($chunk));
            $limit = 74;
        }

        return $folded.$line;
    }
}
