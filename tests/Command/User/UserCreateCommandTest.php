<?php

namespace App\Tests\Command\User;

use App\Entity\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserCreateCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);

        $command = $application->find('app:user:create');
        $this->commandTester = new CommandTester($command);
    }

    protected function tearDown(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Clean up test users
        $users = $entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $entityManager->remove($user);
        }
        $entityManager->flush();

        parent::tearDown();
    }

    public function testCreateUserSuccess(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => 'testuser',
            '--password' => 'testpassword123',
        ]);

        $this->commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User "testuser" was created.', $this->commandTester->getDisplay());

        // Verify user was created in database
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => 'testuser']);

        $this->assertNotNull($user);
        $this->assertEquals('testuser', $user->getUsername());
        $this->assertTrue($user->isEnabled());

        // Verify password was hashed
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->assertTrue($passwordHasher->isPasswordValid($user, 'testpassword123'));
    }

    public function testCreateUserWithEmptyUsername(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => '',
        ]);

        $this->assertEquals(2, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('Username must not be empty.', $this->commandTester->getDisplay());
    }

    public function testCreateUserWithWhitespaceUsername(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => '   ',
            '--password' => 'testpassword123',
        ]);

        $this->assertEquals(2, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('Username must not be empty.', $this->commandTester->getDisplay());
    }

    public function testCreateUserWithTrimmedUsername(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => '  trimmeduser  ',
            '--password' => 'testpassword123',
        ]);

        $this->commandTester->assertCommandIsSuccessful();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => 'trimmeduser']);

        $this->assertNotNull($user);
    }

    public function testCreateUserAlreadyExists(): void
    {
        // Create user first
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = new User();
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user
            ->setUsername('existinguser')
            ->setPassword($passwordHasher->hashPassword($user, 'password'));

        $entityManager->persist($user);
        $entityManager->flush();

        // Try to create the same user again
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => 'existinguser',
            '--password' => 'testpassword123',
        ]);

        $this->assertEquals(1, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('User "existinguser" already exists.', $this->commandTester->getDisplay());
    }

    public function testCreateUserWithEmptyPassword(): void
    {
        $this->commandTester->execute([
            'command' => 'app:user:create',
            'username' => 'newuser',
            '--password' => '',
        ]);

        $this->assertEquals(2, $this->commandTester->getStatusCode());
        $this->assertStringContainsString('Password must not be empty.', $this->commandTester->getDisplay());

        // Verify user was not created
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => 'newuser']);

        $this->assertNull($user);
    }
}
