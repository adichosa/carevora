<?php

namespace App\Libraries;

use Throwable;

class Turnstile
{
    public function active(): bool
    {
        return ENVIRONMENT === 'production';
    }

    public function siteKey(): string
    {
        return trim((string) env('TURNSTILE_SITE_KEY', ''));
    }

    public function verify(string $token, string $ipAddress = ''): bool
    {
        if (! $this->active()) return true;
        $secret = trim((string) env('TURNSTILE_SECRET_KEY', ''));
        if ($secret === '' || $token === '') return false;
        try {
            $params = ['secret' => $secret, 'response' => $token];
            if ($ipAddress !== '') $params['remoteip'] = $ipAddress;
            $response = service('curlrequest', ['timeout' => 5, 'connect_timeout' => 3])->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                ['form_params' => $params, 'http_errors' => false]
            );
            $result = json_decode($response->getBody(), true);
            return $response->getStatusCode() === 200 && is_array($result) && ($result['success'] ?? false) === true;
        } catch (Throwable $exception) {
            log_message('error', 'Turnstile verification failed: {message}', ['message' => $exception->getMessage()]);
            return false;
        }
    }
}
