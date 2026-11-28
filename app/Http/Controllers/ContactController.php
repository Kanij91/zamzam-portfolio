<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Contact\SubmitContactMessage;
use App\Exceptions\ContactRateLimitExceeded;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class ContactController extends Controller
{
    public function store(Request $request, SubmitContactMessage $action): RedirectResponse|Response
    {
        try {
            $action->handle($request->all(), (string) $request->ip());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(url('/#contact'));
        } catch (ContactRateLimitExceeded $exception) {
            return response()
                ->view('errors.429', [
                    'retryMinutes' => $exception->retryAfterMinutes(),
                ], 429)
                ->header('Retry-After', (string) max(1, $exception->availableInSeconds));
        }

        return redirect()
            ->to(url('/#contact'), 303)
            ->with('contact_status', 'sent');
    }
}
