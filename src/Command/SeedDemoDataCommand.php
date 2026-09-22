<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Item;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-demo-data',
    description: 'Seeds the database with example categories and items.',
)]
final class SeedDemoDataCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $this->entityManager->createQuery('DELETE FROM App\\Entity\\Item')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\Category')->execute();

        $categories = [
            [
                'name' => 'Beach',
                'description' => 'Sea, sun and relaxing getaways.',
                'items' => [
                    ['name' => 'Hotel Stay', 'description' => '3-night seaside hotel', 'amount' => '299.99'],
                    ['name' => 'Beach Tour', 'description' => 'Island boat trip', 'amount' => '149.50'],
                ],
            ],
            [
                'name' => 'Mountain',
                'description' => 'Adventure travel and fresh air.',
                'items' => [
                    ['name' => 'Cabin Booking', 'description' => 'Mountain cabin weekend', 'amount' => '420.00'],
                    ['name' => 'Hiking Pass', 'description' => 'National park hiking access', 'amount' => '65.00'],
                ],
            ],
            [
                'name' => 'City',
                'description' => 'Urban breaks and culture.',
                'items' => [
                    ['name' => 'Museum Tickets', 'description' => 'Two-day city museum pass', 'amount' => '88.00'],
                    ['name' => 'City Escape', 'description' => 'Weekend city break package', 'amount' => '310.75'],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $category = new Category($categoryData['name'], $categoryData['description']);

            foreach ($categoryData['items'] as $itemData) {
                $item = new Item(
                    $itemData['name'],
                    $itemData['amount'],
                    $category,
                    $itemData['description'],
                );

                $this->entityManager->persist($item);
            }

            $this->entityManager->persist($category);
        }

        $this->entityManager->flush();

        $io->success('Demo categories and items have been seeded successfully.');

        return Command::SUCCESS;
    }
}
