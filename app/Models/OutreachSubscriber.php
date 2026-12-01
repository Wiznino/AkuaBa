<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutreachSubscriber extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
    ];

    protected function casts(): array
    {
        return [
            'unsubscribed_at' => 'datetime',
        ];
    }
}
