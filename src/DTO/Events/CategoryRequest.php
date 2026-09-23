<?php

namespace App\DTO\Events;

use Symfony\Component\Validator\Constraints as Assert;

final class CategoryRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $categoryId,

        #[Assert\All([
            new Assert\Uuid(),
        ])]
        /** @var array<string> $itemIds */
        public array $itemIds,
    ) {
    }
}
