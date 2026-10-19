<?php

namespace App\Controller\Settings;

use App\Entity\Security\User;
use InvalidArgumentException;
use App\Entity\Settings\UserSetting;
use App\Controller\BaseApiController;
use App\Entity\Settings\SettingDefinition;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/api/settings', name: 'settings_')]
final class SettingsController extends BaseApiController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json($this->view());
    }

    /** Body: { "reminder_days": "14", "send_mails": "1" } */
    #[Route('', name: 'update', methods: ['PUT'])]
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $definitions = $this->definitions();
        $stored = $this->storedValues($user);

        $normalized = [];
        $errors = [];

        foreach ($request->getPayload()->all() as $key => $input) {
            if (!isset($definitions[$key])) {
                $errors[$key] = 'Unknown setting.';
                continue;
            }

            try {
                $normalized[$key] = $definitions[$key]->normalize($input);
            } catch (InvalidArgumentException $exception) {
                $errors[$key] = $exception->getMessage();
            }
        }

        if ([] !== $errors) {
            return $this->json(['error' => 'Invalid settings.', 'errors' => $errors], 400);
        }

        foreach ($normalized as $key => $value) {
            if (isset($stored[$key])) {
                $stored[$key]->setValue($value);
            } else {
                $this->entityManager->persist(new UserSetting($user, $definitions[$key], $value));
            }
        }

        $this->entityManager->flush();

        return $this->json($this->view());
    }

    /** @return list<array<string, mixed>> */
    private function view(): array
    {
        /** @var User $user */
        $user = $this->getUser();
        $stored = $this->storedValues($user);

        return array_values(array_map(
            static fn (SettingDefinition $d) => [
                'key' => $d->getKey(),
                'label' => $d->getLabel(),
                'description' => $d->getDescription(),
                'type' => $d->getType()->value,
                'value' => ($stored[$d->getKey()] ?? null)?->getValue() ?? $d->getDefaultValue(),
                'defaultValue' => $d->getDefaultValue(),
                'options' => $d->getOptions(),
            ],
            $this->definitions(),
        ));
    }

    /** @return array<string, SettingDefinition> */
    private function definitions(): array
    {
        $result = [];

        foreach ($this->entityManager->getRepository(SettingDefinition::class)->findBy([], ['sortOrder' => 'ASC']) as $definition) {
            $result[$definition->getKey()] = $definition;
        }

        return $result;
    }

    /** @return array<string, UserSetting> */
    private function storedValues(User $user): array
    {
        $result = [];

        $rows = $this->entityManager->createQueryBuilder()
            ->select('us', 'd')
            ->from(UserSetting::class, 'us')
            ->join('us.definition', 'd')
            ->where('us.user = :user')
            ->setParameter('user', $user->getId(), 'uuid')
            ->getQuery()
            ->getResult();

        /** @var UserSetting $row */
        foreach ($rows as $row) {
            $result[$row->definition->getKey()] = $row;
        }

        return $result;
    }
}
