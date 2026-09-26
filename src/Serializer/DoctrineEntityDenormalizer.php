<?php

namespace App\Serializer;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class DoctrineEntityDenormalizer implements DenormalizerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param class-string<object> $type
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): object
    {
        // Holt die ID, egal ob als Zahl/String (`"category": 3`) oder Objekt (`"category": {"id": 3}`)
        $id = is_array($data) ? ($data['id'] ?? null) : $data;

        if (!$id) {
            throw new NotFoundHttpException("Keine ID für Entity vom Typ {$type} angegeben.");
        }
        $entity = $this->entityManager->find($type, $id);

        if (!$entity) {
            throw new NotFoundHttpException("Entity vom Typ {$type} mit ID {$id} wurde nicht gefunden.");
        }

        return $entity;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        // 1. Prüfen, ob eine Klasse existiert und eine Doctrine-Entity ist
        if (!class_exists($type) || $this->entityManager->getMetadataFactory()->isTransient($type)) {
            return false;
        }

        // 2. WICHTIG: Wenn die Daten ein verschachteltes Array aller Feldern des Haupt-Objekts sind,
        // soll das Objekt NEU erstellt und nicht in der DB gesucht werden.
        // Ein Entity-Verweis (z.B. Category) ist meist eine ID (int/string) oder ein kleines ID-Array `{"id": 3}`.
        if (is_array($data) && count($data) > 1 && !isset($data['id'])) {
            return false;
        }

        return is_scalar($data) || (is_array($data) && isset($data['id']));
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'object' => false,
        ];
    }
}
