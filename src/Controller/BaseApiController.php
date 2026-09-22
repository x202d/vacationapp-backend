<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class BaseApiController extends AbstractController
{
    public function __construct(
        protected readonly EntityManagerInterface $entityManager,
        protected readonly DenormalizerInterface $serializer,
        protected readonly ValidatorInterface $validator,
    ) {
    }

    protected function deserializeRequest(
        string $class,
        Request $request,
        array $context = []
    ): object {
        try {
            $data = $this->serializer->denormalize(
                json_decode(
                    $request->getContent(),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
                $class,
                'json',
                $context
            );
        } catch (\JsonException|\Throwable $exception) {
            if ($exception instanceof BadRequestHttpException) {
                throw $exception;
            }

            throw new BadRequestHttpException(
                'Invalid request data.',
                $exception
            );
        }

        $this->validateEntity($data);

        return $data;
    }

    /**
     * Deserialisiert eine Entity und löst Relations anhand ihrer UUID auf.
     *
     * Beispiel:
     *
     * {
     *     "name": "Packliste",
     *     "tourType": "01994f2e-..."
     * }
     *
     * $relations = [
     *     'tourType' => TourType::class,
     * ];
     */
    protected function deserializeRequestWithRelations(
        string $class,
        Request $request,
        array $relations = [],
        array $context = []
    ): object {
        try {
            $data = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw new BadRequestHttpException(
                'Invalid JSON.',
                $exception
            );
        }

        if (!is_array($data)) {
            throw new BadRequestHttpException(
                'Request body must contain a JSON object.'
            );
        }

        foreach ($relations as $property => $relationClass) {
            if (!array_key_exists($property, $data)) {
                continue;
            }

            $id = $data[$property];

            if ($id === null) {
                $data[$property] = null;
                continue;
            }

            if (!is_string($id) || $id === '') {
                throw new BadRequestHttpException(
                    sprintf(
                        'Relation "%s" must contain a valid UUID.',
                        $property
                    )
                );
            }

            $entity = $this->entityManager
                ->getRepository($relationClass)
                ->find($id);

            if (!$entity) {
                throw new BadRequestHttpException(
                    sprintf(
                        '%s with ID "%s" was not found.',
                        $relationClass,
                        $id
                    )
                );
            }

            $data[$property] = $entity;
        }

        try {
            $entity = $this->serializer->denormalize(
                $data,
                $class,
                'json',
                $context
            );
        } catch (\Throwable $exception) {
            throw new BadRequestHttpException(
                'Invalid request data.',
                $exception
            );
        }

        $this->validateEntity($entity);

        return $entity;
    }

    protected function validateEntity(object $entity): void
    {
        $errors = $this->validator->validate($entity);

        if (count($errors) === 0) {
            return;
        }

        $messages = [];

        foreach ($errors as $error) {
            $messages[$error->getPropertyPath()] = $error->getMessage();
        }

        throw new BadRequestHttpException(
            json_encode($messages, JSON_THROW_ON_ERROR)
        );
    }

    protected function jsonResponse(
        mixed $data,
        array $groups = []
    ): JsonResponse {
        return $this->json(
            $data,
            200,
            [],
            $groups !== []
                ? ['groups' => $groups]
                : []
        );
    }
}
