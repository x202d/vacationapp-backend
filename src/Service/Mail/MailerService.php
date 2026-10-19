<?php

namespace App\Service\Mail;

use Throwable;
use Psr\Log\LoggerInterface;
use App\Entity\Security\User;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\Exception\ORMException;
use App\Service\Settings\SettingsService;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class MailerService
{
    public function __construct(
        private MailerInterface $mailer,
        private SettingsService $settings,
        private LocaleSwitcher $localeSwitcher,
        private LoggerInterface $logger,
        #[Autowire('%env(MAILER_FROM_ADDRESS)%')]
        private string $fromAddress,
        #[Autowire('%env(MAILER_FROM_NAME)%')]
        private string $fromName,
    ) {
    }

    /**
     * Benachrichtigung an einen User. Beachtet dessen Einstellungen
     * ("send_mails", "language") und verschickt nichts ohne E-Mail-Adresse.
     *
     * @param array<string, mixed> $context
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function sendToUser(User $user, string $subject, string $template, array $context = []): bool
    {
        if (null === $user->getEmail() || true !== $this->settings->get('send_mails', $user)) {
            return false;
        }

        $locale = (string) $this->settings->get('language', $user);

        return $this->localeSwitcher->runWithLocale(
            $locale,
            fn (): bool => $this->deliver($user->getEmail(), $subject, $template, $context + ['user' => $user]),
        );
    }

    /**
     * Systemmail, unabhängig von den Einstellungen (z. B. Passwort zurücksetzen).
     *
     * @param array<string, mixed> $context
     */
    public function sendSystem(string $to, string $subject, string $template, array $context = []): bool
    {
        return $this->deliver($to, $subject, $template, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function deliver(string $to, string $subject, string $template, array $context): bool
    {
        $email = new TemplatedEmail()
            ->from(new Address($this->fromAddress, $this->fromName))
            ->to($to)
            ->subject($subject)
            ->htmlTemplate($template)
            ->context($context);

        try {
            $this->mailer->send($email);
        } catch (Throwable $exception) {
            // Ein Mailfehler soll die eigentliche Aktion nicht abbrechen
            $this->logger->error('Mail could not be sent.', [
                'to' => $to,
                'subject' => $subject,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}
