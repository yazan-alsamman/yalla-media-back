<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MetaConnection;
use App\Models\User;
use App\Services\Meta\MetaOAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MetaOAuthController extends Controller
{
    public function authUrl(Request $request, MetaOAuthService $oauth): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'url' => $oauth->buildAuthorizationUrl($request->user()),
            ],
        ]);
    }

    public function callback(Request $request, MetaOAuthService $oauth): RedirectResponse
    {
        $frontend = rtrim((string) config('services.meta.frontend_redirect', 'http://localhost:5173/integrations/meta-callback'), '?&');

        $error = $request->query('error_description') ?? $request->query('error');
        if ($error) {
            return redirect()->away($frontend.'?'.http_build_query(['meta_error' => (string) $error]));
        }

        $code = $request->query('code');
        $state = $request->query('state');
        if (! is_string($code) || $code === '' || ! is_string($state) || $state === '') {
            return redirect()->away($frontend.'?'.http_build_query(['meta_error' => 'missing_oauth_parameters']));
        }

        try {
            $parsed = $oauth->decodeAndVerifyState($state);
            $user = User::query()->findOrFail($parsed['user_id']);

            $short = $oauth->exchangeCodeForShortLivedToken($code);
            $long = $oauth->exchangeForLongLivedToken($short['access_token']);

            $expiresIn = $long['expires_in'] ?? null;
            $expires = is_int($expiresIn) && $expiresIn > 0
                ? now()->addSeconds($expiresIn)
                : now()->addDays(55);

            MetaConnection::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'access_token' => $long['access_token'],
                    'token_expires_at' => $expires,
                    'scopes' => $oauth->scopesString(),
                    'meta_user_id' => $oauth->meId($long['access_token']),
                    'last_error' => null,
                ],
            );

            return redirect()->away($frontend.'?'.http_build_query(['meta_connected' => '1']));
        } catch (\Throwable $e) {
            return redirect()->away($frontend.'?'.http_build_query(['meta_error' => $e->getMessage()]));
        }
    }
}
