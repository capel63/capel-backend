<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class FcmToken extends CapelModel
{
    use SoftDeletes;

    protected $hidden = ['fcm_token', 'token_hash'];
}
