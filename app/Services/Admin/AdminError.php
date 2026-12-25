<?php

namespace App\Services\Admin;

use RuntimeException;

class AdminError extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
