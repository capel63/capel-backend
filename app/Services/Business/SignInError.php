<?php

namespace App\Services\Business;

use RuntimeException;

class SignInError extends RuntimeException
{
    public function __construct(string $message, public readonly bool $field = false, public readonly bool $captcha = false)
    {
        parent::__construct($message);
    }
}
