<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Actions\Contact\SubmitContactMessage;
use App\Exceptions\ContactRateLimitExceeded;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class ContactForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public string $company_website = '';

    public ?string $status = null;

    public int $retryMinutes = 0;

    public function submit(SubmitContactMessage $action): void
    {
        $this->status = null;
        $this->retryMinutes = 0;
        $this->resetErrorBag();

        try {
            $action->handle([
                'name' => $this->name,
                'email' => $this->email,
                'subject' => $this->subject,
                'message' => $this->message,
                'company_website' => $this->company_website,
            ], (string) request()->ip());
        } catch (ContactRateLimitExceeded $exception) {
            $this->status = 'limited';
            $this->retryMinutes = $exception->retryAfterMinutes();

            return;
        }

        $this->reset(['name', 'email', 'subject', 'message', 'company_website']);
        $this->status = 'sent';
    }

    public function render(): View
    {
        return view('livewire.contact-form');
    }
}
