<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');
        $expected = config('services.meta.webhook_verify_token');

        if ($mode === 'subscribe' && $expected && is_string($token) && hash_equals((string) $expected, $token)) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request): \Illuminate\Http\JsonResponse
    {
        $secret = (string) config('services.meta.app_secret');
        $sig = $request->header('X-Hub-Signature-256');
        if ($secret === '' || ! is_string($sig) || ! str_starts_with($sig, 'sha256=')) {
            return response()->json(['success' => false], 403);
        }

        $payload = $request->getContent();
        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false], 403);
        }

        Log::info('meta.webhook.payload', ['body' => $request->all()]);

        return response()->json(['success' => true]);
    }
}
