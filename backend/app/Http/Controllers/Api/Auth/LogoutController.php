<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController
{
    public function __invoke(Request $request): JsonResponse
    {
        $account = $request->user();
        $user = $account?->user;
        $currentToken = $account?->currentAccessToken();

        if ($user) {
            $fcmToken = $request->input('fcm_token');

            if (is_string($fcmToken) && $fcmToken !== '') {
                FcmToken::where('user_id', $user->id)
                    ->where('token', $fcmToken)
                    ->delete();
            } elseif (is_string($currentToken?->name) && $currentToken->name !== '') {
                FcmToken::where('user_id', $user->id)
                    ->where('device_name', $currentToken->name)
                    ->delete();
            }
        }

        $currentToken?->delete();

        return response()->json([
            'message' => __('auth.logout'),
        ], 200);
    }
}
