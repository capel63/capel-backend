<?php

namespace App\Models;

class ContactMessage extends CapelModel
{
    public const UPDATED_AT = null;

    protected $casts = ['emailed' => 'boolean'];
}
