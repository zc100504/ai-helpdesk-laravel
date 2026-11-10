<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile ("are you human?") check for the field the widget
 * adds to the form: cf-turnstile-response.
 *
 * - Off when the keys aren't configured (local dev, tests): always passes.
 * - Missing token, or Cloudflare says the token is not valid → fails.
 * - Cloudflare's verify endpoint unreachable → passes and logs a warning,
 *   so a Cloudflare hiccup can't lock every villager and officer out.
 *   (The site itself is served through Cloudflare, so this is rare.)
 */
class Turnstile implements ValidationRule
{
    public const FIELD = 'cf-turnstile-response';

    /** Run even when the field is missing/empty, with our own message */
    public bool $implicit = true;

    public function __construct(private string $message) {}

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    /** The validation rule for this form, or [] when Turnstile is off. */
    public static function rules(string $message): array
    {
        return self::enabled() ? [self::FIELD => [new self($message)]] : [];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }
        if (! is_string($value) || $value === '' || strlen($value) > 2048) {
            $fail($this->message);
            return;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(config('services.turnstile.verify_url'), [
                'secret'   => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => request()->ip(),   // real visitor IP via trusted proxies
            ]);
        } catch (\Throwable $e) {
            Log::warning('Turnstile verify unreachable, letting the request through: ' . $e->getMessage());
            return;
        }

        if (! $response->successful()) {
            Log::warning('Turnstile verify answered HTTP ' . $response->status() . ', letting the request through');
            return;
        }

        if ($response->json('success') !== true) {
            Log::info('Turnstile rejected a token', ['errors' => $response->json('error-codes')]);
            $fail($this->message);
        }
    }
}
