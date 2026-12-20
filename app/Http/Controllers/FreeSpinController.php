<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Services\FreeSpinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FreeSpinController extends Controller
{
    public function __construct(
        protected FreeSpinService $freeSpinService
    ) {}

    /**
     * Get the authenticated player (from player guard or default web guard).
     */
    protected function getAuthenticatedPlayer(): ?Player
    {
        $user = Auth::guard('player')->user() ?? Auth::user();
        if (!$user) {
            return null;
        }

        if ($user instanceof Player) {
            return $user;
        }

        // If user is from users table mapping to player
        return Player::find($user->id);
    }

    /**
     * Get current Daily Free Spin eligibility and wheel configuration.
     */
    public function status(Request $request): JsonResponse
    {
        $player = $this->getAuthenticatedPlayer();
        $eligibility = $this->freeSpinService->checkEligibility($player);

        return response()->json([
            'success' => true,
            'authenticated' => $player !== null,
            'data' => $eligibility,
        ]);
    }

    /**
     * Submit free spin request and receive authoritative result.
     */
    public function spin(Request $request): JsonResponse
    {
        $player = $this->getAuthenticatedPlayer();
        if (!$player) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Please log in to spin the Daily Free Spin wheel.',
            ], 401);
        }

        try {
            $result = $this->freeSpinService->executeSpin($player, $request->ip(), $request->userAgent());

            return response()->json([
                'success' => true,
                'status' => 'success',
                ...$result,
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => \App\Support\SafeError::message($e),
            ], $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'An error occurred while processing your spin. Please try again.',
            ], 500);
        }
    }

    /**
     * Get player's assigned Free Spin coupons / vouchers.
     */
    public function coupons(Request $request): JsonResponse
    {
        $player = $this->getAuthenticatedPlayer();
        if (!$player) {
            return response()->json([
                'success' => false,
                'data' => ['active' => [], 'redeemed' => []],
            ], 401);
        }

        $coupons = $this->freeSpinService->getPlayerCoupons($player);

        return response()->json([
            'success' => true,
            'data' => $coupons,
        ]);
    }
}
