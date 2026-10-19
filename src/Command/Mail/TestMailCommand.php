<?php

namespace App\Command\Mail;

use App\Service\Mail\MailerService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:mail:test', description: 'Sends a test mail.')]
final class TestMailCommand extends Command
{
    public function __construct(private readonly MailerService $mailer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('to', InputArgument::REQUIRED, 'Recipient address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $sent = $this->mailer->sendSystem(
            (string) $input->getArgument('to'),
            'Testmail',
            'mail/test.html.twig',
        );

        if (!$sent) {
            $io->error('Mail could not be sent. See the log for details.');

            return Command::FAILURE;
        }

        $io->success('Mail sent.');

        return Command::SUCCESS;
    }
}
