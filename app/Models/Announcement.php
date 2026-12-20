<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'text_bn',
        'text_en',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
