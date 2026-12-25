<?php

namespace App\Services\Business;

use RuntimeException;

class BusinessDetailsError extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
