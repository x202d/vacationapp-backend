<?php

namespace App\Service\Mail;

use Throwable;
use App\Entity\Events\Event;
use Psr\Log\LoggerInterface;
use App\Entity\Security\User;
use App\Entity\Events\EventCategory;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\Settings\SettingsService;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class EventNotifierService
{
    public function __construct(
        private EntityManagerInterface $em,
        private SettingsService $settings,
        private MailerService $mailer,
        private TranslatorInterface $translator,
        private LoggerInterface $logger,
        #[Autowire('%env(APP_FRONTEND_URL)%')]
        private string $frontendUrl,
    ) {
    }

    /**
     * Benachrichtigt alle aktiven User mit E-Mail-Adresse, die "send_mails" eingeschaltet haben.
     * Wirft nie eine Exception: Das Event ist zu diesem Zeitpunkt bereits gespeichert.
     *
     * @return int Anzahl der versendeten Mails
     */
    public function notifyCreated(Event $event): int
    {
        $sent = 0;

        $context = [
            'event' => $event,
            'eventUrl' => sprintf(
                '%s/events/%s',
                rtrim($this->frontendUrl, '/'),
                $event->getId()?->toRfc4122(),
            ),
            'categoryCount' => $event->getCategories()->count(),
            'itemCount' => array_sum(array_map(
                static fn (EventCategory $category): int => $category->getItems()->count(),
                $event->getCategories()->toArray(),
            )),
        ];

        try {
            foreach ($this->recipients() as $user) {
                $subject = $this->translator->trans(
                    'mail.eventCreated.subject',
                    ['%event%' => $event->getEventName()],
                    'messages',
                    (string) $this->settings->get('language', $user),
                );

                if ($this->mailer->sendToUser($user, $subject, 'mail/event_created.html.twig', $context)) {
                    ++$sent;
                }
            }
        } catch (Throwable $exception) {
            $this->logger->error('Event notification failed.', ['exception' => $exception]);
        }

        return $sent;
    }

    /**
     * @return list<User>
     */
    private function recipients(): array
    {
        /** @var list<User> $users */
        $users = $this->em->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.enabled = true')
            ->andWhere('u.email IS NOT NULL')
            ->getQuery()
            ->getResult();

        return $users;
    }
}
