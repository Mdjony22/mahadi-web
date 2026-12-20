<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    protected $table = 'push_subscriptions';

    protected $fillable = [
        'player_id',
        'admin_id',
        'agent_id',
        'user_type',
        'fcm_token',
        'endpoint',
        'p256dh',
        'auth',
        'user_agent',
        'device_uuid',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    /**
     * Scope for Admin device subscriptions
     */
    public function scopeAdmins($query)
    {
        return $query->where(function ($q) {
            $q->where('user_type', 'admin')
              ->orWhereNotNull('admin_id');
        });
    }

    /**
     * Scope for a specific Agent's device subscriptions
     */
    public function scopeForAgent($query, $agentId)
    {
        $allIds = [(int)$agentId];
        try {
            $profile = \App\Models\AgentProfile::where('agent_id', $agentId)
                ->orWhere('id', $agentId)
                ->first();
            if ($profile) {
                if ($profile->agent_id) $allIds[] = (int)$profile->agent_id;
                if ($profile->id) $allIds[] = (int)$profile->id;
                if ($profile->user_id) $allIds[] = (int)$profile->user_id;
            }
        } catch (\Throwable $e) {}
        $allIds = array_values(array_unique(array_filter($allIds)));

        return $query->where(function ($q) use ($allIds) {
            $q->whereIn('agent_id', $allIds)
              ->orWhere(function ($sq) use ($allIds) {
                  $sq->where('user_type', 'agent')
                     ->whereIn('agent_id', $allIds);
              });
        });
    }

    /**
     * Scope for a specific Player's device subscriptions
     */
    public function scopeForPlayer($query, $playerId)
    {
        $allIds = [(int)$playerId];
        try {
            $player = \App\Models\Player::find($playerId);
            if ($player) {
                $user = \App\Models\User::where('username', $player->username)->first();
                if ($user) $allIds[] = (int)$user->id;
            }
        } catch (\Throwable $e) {}
        $allIds = array_values(array_unique(array_filter($allIds)));

        return $query->where(function ($q) use ($allIds) {
            $q->whereIn('player_id', $allIds)
              ->orWhere(function ($sq) use ($allIds) {
                  $sq->where('user_type', 'player')
                     ->whereIn('player_id', $allIds);
              });
        });
    }
}

