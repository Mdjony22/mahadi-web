<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ActivityLog extends Model
{
    use HasFactory, \App\Traits\HasBdTimezone;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_type',
        'user_id',
        'user_name',
        'action',
        'description',
        'ip_address',
    ];

    public static function log(string $action, string $description, ?string $userType = null, ?int $userId = null, ?string $userName = null, ?string $ip = null): self
    {
        return static::create([
            'user_type' => $userType,
            'user_id' => $userId,
            'user_name' => $userName,
            'action' => $action,
            'description' => $description,
            'ip_address' => $ip ?? request()->ip(),
        ]);
    }
}
