<?php

namespace App\Services\Meta;

use App\Exceptions\MetaGraphException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaGraphClient
{
    private string $version;

    private int $maxRetries;

    public function __construct(?string $version = null, ?int $maxRetries = null)
    {
        $this->version = ltrim((string) ($version ?? config('services.meta.api_version', 'v21.0')), '/');
        $this->maxRetries = max(1, (int) ($maxRetries ?? config('services.meta.graph_max_retries', 3)));
    }

    public static function make(): self
    {
        return new self;
    }

    public function apiVersion(): string
    {
        return $this->version;
    }

    private function graphRoot(): string
    {
        return "https://graph.facebook.com/{$this->version}";
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query, string $accessToken): array
    {
        $path = ltrim($path, '/');
        $query['access_token'] = $accessToken;

        return $this->send('GET', "{$this->graphRoot()}/{$path}", $query, []);
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public function postForm(string $path, array $form, string $accessToken): array
    {
        $path = ltrim($path, '/');
        $form['access_token'] = $accessToken;

        return $this->send('POST', "{$this->graphRoot()}/{$path}", [], $form);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private function send(string $method, string $url, array $query, array $form): array
    {
        $attempt = 0;
        while (true) {
            $attempt++;
            $client = Http::timeout(60)->connectTimeout(15);

            if ($method === 'GET') {
                $response = $client->get($url, $query);
            } else {
                $response = $client->asForm()->post($url, $form);
            }

            $json = $response->json();
            $payload = is_array($json) ? $json : null;

            if ($response->successful()) {
                return is_array($json) ? $json : [];
            }

            if ($this->shouldRetry($response, $attempt, $payload)) {
                $wait = $this->backoffSeconds($attempt, $response, $payload);
                Log::notice('meta.graph.retry', [
                    'url' => $url,
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'wait_seconds' => $wait,
                ]);
                sleep($wait);

                continue;
            }

            $msg = is_array($json) && isset($json['error']['message'])
                ? (string) $json['error']['message']
                : $response->body();
            $err = is_array($json) && isset($json['error']) && is_array($json['error'])
                ? $json['error']
                : [];
            Log::warning('meta.graph.error', [
                'url' => $url,
                'status' => $response->status(),
                'error' => $err,
            ]);
            throw new MetaGraphException($msg, $response->status(), $err);
        }
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function shouldRetry(Response $response, int $attempt, ?array $payload): bool
    {
        if ($attempt >= $this->maxRetries) {
            return false;
        }

        $status = $response->status();
        if ($status === 429) {
            return true;
        }
        if ($status >= 500 && $status <= 504) {
            return true;
        }

        $code = is_array($payload['error'] ?? null) ? (int) ($payload['error']['code'] ?? 0) : 0;
        // 4 = application-level throttling (Marketing API)
        if ($status === 400 && $code === 4) {
            return true;
        }
        if ($status === 403 && $code === 4) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function backoffSeconds(int $attempt, Response $response, ?array $payload): int
    {
        if ($response->status() === 429) {
            $ra = (int) $response->header('Retry-After', 0);

            return min(60, max(2, $ra > 0 ? $ra : 2 + $attempt));
        }

        $code = is_array($payload['error'] ?? null) ? (int) ($payload['error']['code'] ?? 0) : 0;
        if ($code === 4) {
            return min(60, max(3, 5 * $attempt));
        }

        $base = min(32, 2 ** ($attempt - 1));

        return min(60, $base + random_int(0, 2));
    }
}
