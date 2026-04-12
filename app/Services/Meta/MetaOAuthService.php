<?php

namespace App\Services\Meta;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaOAuthService
{
    public function scopesString(): string
    {
        $scopes = config('services.meta.scopes', []);

        return is_array($scopes) ? implode(',', $scopes) : (string) $scopes;
    }

    public function buildAuthorizationUrl(User $user): string
    {
        $appId = config('services.meta.app_id');
        $redirect = config('services.meta.redirect_uri');
        if (! $appId || ! $redirect) {
            throw new \RuntimeException('META_APP_ID and META_REDIRECT_URI must be configured.');
        }

        $state = $this->encodeState($user);

        $query = http_build_query([
            'client_id' => $appId,
            'redirect_uri' => $redirect,
            'state' => $state,
            'scope' => $this->scopesString(),
            'response_type' => 'code',
        ]);

        $version = ltrim((string) config('services.meta.api_version', 'v21.0'), '/');

        return "https://www.facebook.com/{$version}/dialog/oauth?{$query}";
    }

    public function encodeState(User $user): string
    {
        $key = (string) config('app.key');
        $sig = hash_hmac('sha256', (string) $user->id, $key);
        $payload = ['i' => $user->id, 's' => $sig];

        return rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    }

    /**
     * @return array{user_id: int}
     */
    public function decodeAndVerifyState(string $state): array
    {
        $pad = strlen($state) % 4;
        if ($pad) {
            $state .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($state, '-_', '+/'), true);
        if ($decoded === false) {
            throw new \InvalidArgumentException('Invalid OAuth state.');
        }
        $payload = json_decode($decoded, true);
        if (! is_array($payload) || ! isset($payload['i'], $payload['s'])) {
            throw new \InvalidArgumentException('Invalid OAuth state payload.');
        }
        $uid = (int) $payload['i'];
        $expected = hash_hmac('sha256', (string) $uid, (string) config('app.key'));
        if (! hash_equals($expected, (string) $payload['s'])) {
            throw new \InvalidArgumentException('OAuth state signature mismatch.');
        }

        return ['user_id' => $uid];
    }

    /**
     * @return array{access_token: string, expires_in?: int}
     */
    public function exchangeCodeForShortLivedToken(string $code): array
    {
        $version = ltrim((string) config('services.meta.api_version', 'v21.0'), '/');
        $url = "https://graph.facebook.com/{$version}/oauth/access_token";
        $response = Http::timeout(30)->get($url, [
            'client_id' => config('services.meta.app_id'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'client_secret' => config('services.meta.app_secret'),
            'code' => $code,
        ]);
        $json = $response->json();
        if (! $response->successful() || empty($json['access_token'])) {
            $msg = is_array($json) && isset($json['error']['message'])
                ? (string) $json['error']['message']
                : 'Token exchange failed';

            throw new \RuntimeException($msg);
        }

        return [
            'access_token' => (string) $json['access_token'],
            'expires_in' => isset($json['expires_in']) ? (int) $json['expires_in'] : null,
        ];
    }

    /**
     * @return array{access_token: string, expires_in?: int}
     */
    public function exchangeForLongLivedToken(string $shortLivedAccessToken): array
    {
        $version = ltrim((string) config('services.meta.api_version', 'v21.0'), '/');
        $url = "https://graph.facebook.com/{$version}/oauth/access_token";
        $response = Http::timeout(30)->get($url, [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('services.meta.app_id'),
            'client_secret' => config('services.meta.app_secret'),
            'fb_exchange_token' => $shortLivedAccessToken,
        ]);
        $json = $response->json();
        if (! $response->successful() || empty($json['access_token'])) {
            $msg = is_array($json) && isset($json['error']['message'])
                ? (string) $json['error']['message']
                : 'Long-lived token exchange failed';

            throw new \RuntimeException($msg);
        }

        return [
            'access_token' => (string) $json['access_token'],
            'expires_in' => isset($json['expires_in']) ? (int) $json['expires_in'] : null,
        ];
    }

    /** Refresh / extend an existing long-lived user token (Meta: ~60 days). */
    public function refreshLongLivedToken(string $existingToken): array
    {
        return $this->exchangeForLongLivedToken($existingToken);
    }

    public function meId(string $accessToken): ?string
    {
        try {
            $client = MetaGraphClient::make();
            $data = $client->get('me', ['fields' => 'id'], $accessToken);

            return isset($data['id']) ? (string) $data['id'] : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
