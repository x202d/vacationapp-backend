<?php

namespace App\DTO\Events;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateEventRequest
{
    /**
     * @param CategoryRequest[] $categories
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $tourTypeId,

        #[Assert\Valid]
        public array $categories,
    ) {
    }
}
