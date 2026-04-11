<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function isEnabled(): bool
    {
        $enabled = (bool) config('services.turnstile.enabled', false);
        $siteKey = trim((string) config('services.turnstile.site_key', ''));
        $secretKey = trim((string) config('services.turnstile.secret_key', ''));

        return $enabled && $siteKey !== '' && $secretKey !== '';
    }

    public function siteKey(): string
    {
        return trim((string) config('services.turnstile.site_key', ''));
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        $trimmedToken = trim($token);
        if ($trimmedToken === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $this->secretKey(),
                    'response' => $trimmedToken,
                    'remoteip' => $remoteIp,
                ]);

            $body = $response->json();
            $isSuccess = (bool) data_get($body, 'success', false);

            if (! $isSuccess) {
                Log::warning('Turnstile verification failed.', [
                    'remote_ip' => $remoteIp,
                    'error_codes' => data_get($body, 'error-codes', []),
                ]);
            }

            return $isSuccess;
        } catch (\Throwable $exception) {
            Log::error('Turnstile verification exception: ' . $exception->getMessage());
            return false;
        }
    }

    private function secretKey(): string
    {
        return trim((string) config('services.turnstile.secret_key', ''));
    }
}

