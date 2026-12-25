<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class PushNotification extends CapelModel
{
    use SoftDeletes;

    protected $table = 'notifications';

    protected $casts = [
        'scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'recipients_at' => 'datetime', 'locked_until' => 'datetime',
        'createdAt' => 'datetime', 'updatedAt' => 'datetime', 'product_id' => 'integer',
        'all_user' => 'integer', 'delivered' => 'integer', 'failed' => 'integer', 'opened' => 'integer', 'pending' => 'integer',
    ];
}
