<?php

declare(strict_types=1);

namespace App\Actions\Contact;

use App\Enums\ContactResult;
use App\Exceptions\ContactRateLimitExceeded;
use App\Models\ContactMessage;
use App\Support\ContactMessageRules;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

final class SubmitContactMessage
{
    /**
     * Validate, honeypot-check, rate-limit, and persist a visitor contact enquiry.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input, string $ip): ContactResult
    {
        $maxAttempts = (int) config('portfolio.contact.rate_limit.max_attempts', 3);
        $decaySeconds = (int) config('portfolio.contact.rate_limit.decay_seconds', 600);
        $key = 'contact:'.sha1($ip);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw new ContactRateLimitExceeded(RateLimiter::availableIn($key));
        }

        $honeypot = $input['company_website'] ?? null;

        if (is_string($honeypot) && trim($honeypot) !== '') {
            RateLimiter::hit($key, $decaySeconds);

            return ContactResult::Discarded;
        }

        $subject = isset($input['subject']) && is_string($input['subject'])
            ? trim($input['subject'])
            : null;

        $normalized = [
            'name' => isset($input['name']) && is_string($input['name']) ? trim($input['name']) : $input['name'] ?? null,
            'email' => isset($input['email']) && is_string($input['email']) ? trim($input['email']) : $input['email'] ?? null,
            'subject' => $subject === '' ? null : $subject,
            'message' => isset($input['message']) && is_string($input['message']) ? trim($input['message']) : $input['message'] ?? null,
        ];

        /** @var array{name: string, email: string, subject: ?string, message: string} $validated */
        $validated = Validator::make($normalized, ContactMessageRules::rules())->validate();

        RateLimiter::hit($key, $decaySeconds);

        ContactMessage::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'] ?? null,
            'message' => $validated['message'],
            'read_at' => null,
        ]);

        return ContactResult::Stored;
    }
}
