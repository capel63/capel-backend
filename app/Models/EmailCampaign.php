<?php

namespace App\Models;

class EmailCampaign extends CapelModel
{
    public const UPDATED_AT = null;

    protected $casts = ['scheduled_at' => 'datetime', 'completed_at' => 'datetime', 'createdAt' => 'datetime', 'total' => 'integer', 'sent' => 'integer', 'failed' => 'integer'];
}
