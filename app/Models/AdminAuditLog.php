<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AdminAuditLog extends Model
{
    use \App\Traits\HasBdTimezone;
    protected $fillable = [
        'admin_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'details',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->admin_id)) {
                $model->admin_id = Auth::guard('admin')->id()
                    ?? Auth::guard('web')->id()
                    ?? Auth::id()
                    ?? session('admin_id');

                if (empty($model->admin_id)) {
                    $firstAdmin = Admin::first() ?? User::first();
                    $model->admin_id = $firstAdmin ? $firstAdmin->id : 1;
                }
            }
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
