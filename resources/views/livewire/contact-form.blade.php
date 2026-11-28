@props(['contactEmail' => 'Zamzammoha100@gmail.com'])
<div class="rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none sm:p-8">
    @if($status === 'sent' || session('contact_status') === 'sent')
        <div role="status" aria-live="polite" class="mb-6 rounded-lg border border-success/30 bg-primary-subtle px-4 py-3 text-sm font-medium text-success">
            Thank you for your message. I have received your enquiry and will respond as soon as possible.
        </div>
    @endif

    @if($status === 'limited')
        <div role="alert" aria-live="assertive" class="mb-6 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm font-medium text-danger">
            You have reached the contact submission limit. Please try again in {{ $retryMinutes }} {{ \Illuminate\Support\Str::plural('minute', $retryMinutes) }}.
        </div>
    @endif

    <form
        wire:submit="submit"
        action="{{ route('contact.store') }}"
        method="POST"
        novalidate
        class="relative space-y-5"
    >
        @csrf

        <div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">
            <label for="company_website">Leave this field empty</label>
            <input
                type="text"
                id="company_website"
                name="company_website"
                wire:model="company_website"
                tabindex="-1"
                autocomplete="off"
                value=""
            >
        </div>

        <div>
            <label for="contact-name" class="block text-sm font-medium text-text">
                Name <span aria-hidden="true" class="text-danger">*</span>
            </label>
            <input
                type="text"
                id="contact-name"
                name="name"
                wire:model="name"
                value="{{ old('name', $name) }}"
                required
                maxlength="100"
                autocomplete="name"
                @if($errors->has('name'))
                    aria-invalid="true"
                    aria-describedby="contact-name-error"
                @endif
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-border bg-bg px-3.5 py-2.5 text-sm text-text placeholder:text-text-muted focus:border-primary"
                placeholder="Your full name"
            >
            @error('name')
                <p id="contact-name-error" class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact-email" class="block text-sm font-medium text-text">
                Email <span aria-hidden="true" class="text-danger">*</span>
            </label>
            <input
                type="email"
                id="contact-email"
                name="email"
                wire:model="email"
                value="{{ old('email', $email) }}"
                required
                maxlength="255"
                autocomplete="email"
                @if($errors->has('email'))
                    aria-invalid="true"
                    aria-describedby="contact-email-error"
                @endif
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-border bg-bg px-3.5 py-2.5 text-sm text-text placeholder:text-text-muted focus:border-primary"
                placeholder="you@example.com"
            >
            @error('email')
                <p id="contact-email-error" class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact-subject" class="block text-sm font-medium text-text">
                Subject <span class="text-xs font-normal text-text-muted">(optional)</span>
            </label>
            <input
                type="text"
                id="contact-subject"
                name="subject"
                wire:model="subject"
                value="{{ old('subject', $subject) }}"
                maxlength="150"
                @if($errors->has('subject'))
                    aria-invalid="true"
                    aria-describedby="contact-subject-error"
                @endif
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-border bg-bg px-3.5 py-2.5 text-sm text-text placeholder:text-text-muted focus:border-primary"
                placeholder="ICT support, role enquiry, or project"
            >
            @error('subject')
                <p id="contact-subject-error" class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact-message" class="block text-sm font-medium text-text">
                Message <span aria-hidden="true" class="text-danger">*</span>
            </label>
            <textarea
                id="contact-message"
                name="message"
                wire:model="message"
                rows="4"
                required
                maxlength="5000"
                @if($errors->has('message'))
                    aria-invalid="true"
                    aria-describedby="contact-message-error"
                @endif
                class="mt-1.5 block w-full rounded-lg border border-border bg-bg px-3.5 py-2.5 text-sm text-text placeholder:text-text-muted focus:border-primary"
                placeholder="Tell me a little about how I can help..."
            >{{ old('message', $message) }}</textarea>
            @error('message')
                <p id="contact-message-error" class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <p class="text-xs leading-relaxed text-text-muted">
            <strong class="font-semibold text-text">Privacy notice:</strong> I collect only your name, email address, optional subject and message so that I can reply to your enquiry. Your details are not shared with third parties and are deleted within 12 months, in line with the Kenya Data Protection Act, 2019. To have them deleted sooner, email {{ $contactEmail }}.
        </p>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors duration-150 hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none sm:w-auto"
        >
            <span wire:loading.remove wire:target="submit">Send message</span>
            <span wire:loading wire:target="submit">Sending…</span>
        </button>
    </form>
</div>
