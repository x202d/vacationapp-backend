<?php

namespace App\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

class LoginRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    public string $username = '';

    #[Assert\NotBlank]
    public string $password = '';
}
