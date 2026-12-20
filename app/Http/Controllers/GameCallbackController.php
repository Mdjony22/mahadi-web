<?php

namespace App\Http\Controllers;

use App\Services\SoftApiService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GameCallbackController extends Controller
{
    /**
     * Handle incoming SoftAPI settlement / bet notify webhooks.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function handle(Request $request)
    {
        $result = SoftApiService::handleCallback($request);

        $httpCode = $result['http_code'] ?? ($result['success'] ? 200 : 400);
        $balance = (float)($result['balance'] ?? 0.00);

        if ($httpCode === 200) {
            $responseData = [
                'code'    => 0,
                'status'  => 1,
                'error'   => null,
                'message' => 'OK',
                'msg'     => 'OK',
                'balance' => $balance,
                'data'    => [
                    'balance' => $balance,
                ],
            ];

            // If incoming callback contained encrypted payload, add encrypted payload field
            if ($request->has('payload') || isset($request->all()['payload'])) {
                try {
                    $config = SoftApiService::getConfig();
                    $encrypted = SoftApiService::encrypt(['code' => 0, 'message' => 'OK', 'balance' => $balance], $config['api_secret']);
                    $responseData['payload'] = $encrypted;
                    $responseData['data']['payload'] = $encrypted;
                } catch (\Throwable $e) {}
            }

            return response()->json($responseData, 200);
        }

        $errorMsg = $result['message'] ?? 'Callback error';
        return response()->json([
            'code'    => 1,
            'status'  => 0,
            'error'   => $errorMsg,
            'message' => $errorMsg,
            'msg'     => $errorMsg,
            'balance' => $balance,
            'data'    => [
                'balance' => $balance,
                'error'   => $errorMsg,
            ],
        ], $httpCode === 404 ? 404 : ($httpCode === 400 ? 400 : $httpCode));
    }
}

