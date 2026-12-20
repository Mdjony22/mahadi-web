<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Player;
use App\Models\User;
use App\Models\AgentSecuritySignal;
use App\Models\ActivityLog;
use App\Models\PlayerAgentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentSecurityService
{
    /**
     * Analyze Player on Registration or Referral association
     */
    public static function analyzeRegistration($player, ?string $referralCode = null, ?Request $request = null): array
    {
        $request = $request ?? request();
        $ip = $player->last_login_ip ?: $request->ip();
        $userAgent = $request->header('User-Agent') ?? 'Unknown Device';
        $fingerprint = $player->device_fingerprint ?: md5($userAgent . '_' . substr($ip, 0, strrpos($ip, '.')));

        $signals = [];
        $totalRiskPoints = 0;

        // 1. Find referring agent if any
        $agent = null;
        if ($referralCode) {
            $agent = Agent::where('code', trim($referralCode))->first();
        }

        // Signal A: Agent and Player IP Overlap (Self-controlled account detection)
        if ($agent && !empty($agent->last_login_ip) && $agent->last_login_ip === $ip) {
            $risk = 35;
            $totalRiskPoints += $risk;
            $signals[] = self::recordSignal(
                $agent->id,
                $player->id,
                'ip_overlap',
                $risk,
                'high',
                "Direct IP overlap detected: Player {$player->username} registered from identical IP ({$ip}) used by Agent {$agent->username}.",
                $ip,
                $fingerprint
            );
        }

        // Signal B: Device Fingerprint Overlap with Agent
        if ($agent && !empty($agent->device_fingerprint) && $agent->device_fingerprint === $fingerprint) {
            $risk = 40;
            $totalRiskPoints += $risk;
            $signals[] = self::recordSignal(
                $agent->id,
                $player->id,
                'device_collision',
                $risk,
                'critical',
                "Device Fingerprint collision: Player {$player->username} shares identical browser/device profile with Agent {$agent->username}.",
                $ip,
                $fingerprint
            );
        }

        // Signal C: Multi-Account Velocity Check (Multiple accounts created from same IP in 24 hours)
        $sameIpCount = Player::where('last_login_ip', $ip)->where('created_at', '>=', now()->subHours(24))->count();
        if ($sameIpCount >= 3) {
            $risk = 25;
            $totalRiskPoints += $risk;
            $signals[] = self::recordSignal(
                $agent ? $agent->id : null,
                $player->id,
                'multi_account',
                $risk,
                'medium',
                "Velocity alert: {$sameIpCount} Player accounts registered from IP {$ip} within the last 24 hours.",
                $ip,
                $fingerprint
            );
        }

        // Update player risk score
        if ($player instanceof Player || $player instanceof User) {
            $player->risk_score = min(100, ($player->risk_score ?? 0) + $totalRiskPoints);
            if ($player->risk_score >= 30) {
                $player->is_flagged = true;
            }
            $player->device_fingerprint = $fingerprint;
            $player->save();
        }

        // Update agent risk score if applicable
        if ($agent && ($agent instanceof Agent || $agent instanceof User)) {
            $agent->risk_score = min(100, ($agent->risk_score ?? 0) + $totalRiskPoints);
            if ($agent->risk_score >= 30) {
                $agent->is_flagged = true;
            }
            $agent->save();
        }

        return [
            'risk_score' => $totalRiskPoints,
            'is_flagged' => $totalRiskPoints >= 30,
            'signals' => $signals,
        ];
    }

    /**
     * Analyze Player to Agent Cashout / Withdrawal Request for Circular Fund Fraud
     */
    public static function analyzePlayerAgentRequest(PlayerAgentRequest $req, ?Request $request = null): array
    {
        $request = $request ?? request();
        $player = Player::find($req->player_id);
        $agent = Agent::find($req->agent_id);

        $signals = [];
        $totalRisk = 0;

        if ($player && $agent) {
            // Signal 1: Matching IP on Request Submission
            if (!empty($player->last_login_ip) && !empty($agent->last_login_ip) && $player->last_login_ip === $agent->last_login_ip) {
                $risk = 35;
                $totalRisk += $risk;
                $signals[] = self::recordSignal(
                    $agent->id,
                    $player->id,
                    'circular_transfer',
                    $risk,
                    'high',
                    "Circular Transaction: Agent {$agent->username} and Player {$player->username} share matching IP ({$player->last_login_ip}) during Cashout Request #{$req->request_number}.",
                    $player->last_login_ip,
                    $player->device_fingerprint
                );
            }

            // Signal 2: Rapid High-Frequency Turnover Churn
            $recentRequestsCount = PlayerAgentRequest::where('player_id', $player->id)
                ->where('agent_id', $agent->id)
                ->where('created_at', '>=', now()->subHours(6))
                ->count();

            if ($recentRequestsCount >= 4) {
                $risk = 20;
                $totalRisk += $risk;
                $signals[] = self::recordSignal(
                    $agent->id,
                    $player->id,
                    'rapid_turnover',
                    $risk,
                    'medium',
                    "High frequency cashout churn: {$recentRequestsCount} requests generated between Player {$player->username} and Agent {$agent->username} in 6 hours.",
                    $request->ip(),
                    null
                );
            }
        }

        return [
            'risk_score' => $totalRisk,
            'signals' => $signals,
        ];
    }

    /**
     * Record a standardized security signal event
     */
    public static function recordSignal(
        ?int $agentId,
        ?int $playerId,
        string $signalType,
        int $riskScore,
        string $severity,
        string $details,
        ?string $ipAddress = null,
        ?string $fingerprint = null
    ): AgentSecuritySignal {
        $signal = AgentSecuritySignal::create([
            'agent_id' => $agentId,
            'player_id' => $playerId,
            'signal_type' => $signalType,
            'risk_score' => $riskScore,
            'severity' => $severity,
            'details' => $details,
            'ip_address' => $ipAddress,
            'device_fingerprint' => $fingerprint,
            'status' => 'flagged',
        ]);

        ActivityLog::log(
            'Security Signal Detected',
            "[{$severity}] {$details}",
            'system',
            $agentId ?? $playerId,
            $agentId ? "Agent #{$agentId}" : "Player #{$playerId}"
        );

        return $signal;
    }
}
