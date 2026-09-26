<?php

namespace App\DTO\Events;

use Symfony\Component\Validator\Constraints as Assert;

final class CategoryRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $categoryId,

        /** @var list<string> $itemIds */
        #[Assert\All([
            new Assert\Uuid(),
        ])]
        public array $itemIds,
    ) {
    }
}
