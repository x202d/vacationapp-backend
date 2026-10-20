<?php

namespace App\Controller\Calendar;

use DateTimeImmutable;
use App\Entity\Events\Event;
use App\Controller\BaseApiController;
use App\Service\Calendar\IcsCalendarBuilder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[Route('/api/calendar', name: 'calendar_')]
final class CalendarController extends BaseApiController
{
    /** Ältere Events bleiben so lange im Feed, damit er klein bleibt. */
    private const string HISTORY = '-1 year';

    /** Kürzere Token gelten als unsicher, der Feed bleibt dann abgeschaltet. */
    private const int MIN_TOKEN_LENGTH = 32;

    /**
     * Öffentlicher Feed. Der Zugriff läuft ausschließlich über den geheimen Token in der URL,
     * die Route muss in der security.yaml als PUBLIC_ACCESS freigegeben sein.
     */
    #[Route('/{token}.ics', name: 'feed', requirements: ['token' => '[A-Za-z0-9_-]+'], methods: ['GET'])]
    public function feed(
        string $token,
        IcsCalendarBuilder $builder,
        #[Autowire('%env(CALENDAR_FEED_TOKEN)%')]
        string $feedToken,
    ): Response {
        // Kein oder ein zu kurzer Token in der Umgebung: Feed ist abgeschaltet
        if (strlen($feedToken) < self::MIN_TOKEN_LENGTH || !hash_equals($feedToken, $token)) {
            throw $this->createNotFoundException();
        }

        /** @var list<Event> $events */
        $events = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Event::class, 'e')
            ->where('e.startDate >= :from')
            ->setParameter('from', new DateTimeImmutable(self::HISTORY), 'datetime_immutable')
            ->orderBy('e.startDate', 'ASC')
            ->getQuery()
            ->getResult();

        return new Response(
            $builder->build($events),
            Response::HTTP_OK,
            [
                'Content-Type' => 'text/calendar; charset=utf-8',
                'Content-Disposition' => 'inline; filename="events.ics"',
                'Cache-Control' => 'private, max-age=300',
            ],
        );
    }
}
