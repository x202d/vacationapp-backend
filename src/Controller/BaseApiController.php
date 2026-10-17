<?php

namespace App\Controller;

use Throwable;
use JsonException;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

abstract class BaseApiController extends AbstractController
{
    public function __construct(
        protected readonly EntityManagerInterface $entityManager,
        protected readonly DenormalizerInterface $serializer,
        protected readonly ValidatorInterface $validator,
        protected readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     *
     * @throws JsonException
     */
    protected function deserializeRequest(
        string $class,
        Request $request,
        array $context = [],
    ): object {
        try {
            $data = $this->serializer->denormalize(
                json_decode(
                    $request->getContent(),
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                ),
                $class,
                'json',
                $context,
            );
        } catch (Throwable $exception) {
            if ($exception instanceof BadRequestHttpException) {
                throw $exception;
            }

            $this->logger?->error('Fehler bei der Deserialisierung der Anfrage', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            throw new BadRequestHttpException('Ungültige Anfrage.', $exception);
        }
        if (!is_array($data)) {
            $this->validateEntity($data);
        }

        return $data;
    }

    /**
     * @template T of object
     *
     * @param class-string<T>                     $class
     * @param array<string, class-string<object>> $relations
     * @param array<string, mixed>                $context
     *
     * @return T
     *
     * @throws JsonException
     */
    protected function deserializeRequestWithRelations(
        string $class,
        Request $request,
        array $relations = [],
        array $context = [],
    ): object {
        try {
            $data = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new BadRequestHttpException('Invalid JSON.', $exception);
        }

        if (!is_array($data)) {
            throw new BadRequestHttpException('Request body must contain a JSON object.');
        }
        /** @var class-string<object> $relationClass */
        foreach ($relations as $property => $relationClass) {
            if (!array_key_exists($property, $data)) {
                continue;
            }

            $id = $data[$property];

            if (null === $id) {
                $data[$property] = null;
                continue;
            }

            if (!is_string($id) || '' === $id) {
                throw new BadRequestHttpException(sprintf('Relation "%s" must contain a valid UUID.', $property));
            }

            $entity = $this->entityManager
                ->getRepository($relationClass)
                ->find($id);

            if (!$entity) {
                throw new BadRequestHttpException(sprintf('%s with ID "%s" was not found.', $relationClass, $id));
            }

            $data[$property] = $entity;
        }

        try {
            $entity = $this->serializer->denormalize(
                $data,
                $class,
                'json',
                $context,
            );
        } catch (Throwable $exception) {
            $this->logger?->error('Fehler bei der Deserialisierung der Anfrage mit Relationen', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);

            throw new BadRequestHttpException('Ungültige Anfrage.', $exception);
        }

        $this->validateEntity($entity);

        return $entity;
    }

    protected function validateEntity(object $entity): void
    {
        $errors = $this->validator->validate($entity);

        if (0 === count($errors)) {
            return;
        }

        $messages = [];

        foreach ($errors as $error) {
            $messages[$error->getPropertyPath()] = $error->getMessage();
        }

        throw new BadRequestHttpException(json_encode($messages, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<int, string> $groups
     */
    protected function jsonResponse(
        mixed $data,
        array $groups = [],
    ): JsonResponse {
        return $this->json(
            $data,
            200,
            [],
            [] !== $groups
                ? ['groups' => $groups]
                : [],
        );
    }
}
