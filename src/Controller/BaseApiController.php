<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class BaseApiController extends AbstractController
{
    public function __construct(
        protected readonly EntityManagerInterface $entityManager,
        protected readonly SerializerInterface $serializer,
        protected readonly ValidatorInterface $validator
    ) {
    }

    /**
     * @param list<string> $groups
     */
    protected function jsonResponse(mixed $data, array $groups = [], int $status = 200): JsonResponse
    {
        return new JsonResponse($this->serializer->serialize($data, 'json', ['groups' => $groups]), $status, [], true);
    }

    protected function deserializeRequest(string $class, Request $request, array $context = []): object
    {
        $data = $this->serializer->deserialize(
            $request->getContent(),
            $class,
            'json',
            $context
        );
        $this->validateEntity($data);

        return $data;
    }

    protected function validateEntity(object $entity): void
    {
        $errors = $this->validator->validate($entity);

        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getPropertyPath() !== '' ? $error->getPropertyPath().': '.$error->getMessage() : $error->getMessage();
            }

            throw new BadRequestHttpException(implode('; ', $messages));
        }
    }
}
