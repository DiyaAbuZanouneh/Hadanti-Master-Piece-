<?php

namespace App\Services;

// Checks that a webhook really comes from Stripe: the Stripe-Signature header carries a timestamp and
// an HMAC-SHA256 of "timestamp.body" made with the endpoint secret
class StripeWebhookVerifier
{
    // A signed request older than this is refused, so an old one cannot be replayed
    private const TOLERANCE_SECONDS = 300;

    public function isValid(string $payload, ?string $header, ?string $secret): bool
    {
        if (! $header || ! $secret) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1' && $value) {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || ! ctype_digit($timestamp) || ! $signatures) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
