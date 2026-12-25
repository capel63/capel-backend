<?php

namespace App\Services\Admin;

use RuntimeException;

class SignInError extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null, public readonly bool $expired = false)
    {
        parent::__construct($message);
    }
}
