<div class="es-page">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
        <section class="es-card overflow-hidden">
            <div class="relative overflow-hidden border-b border-teal-900/5 bg-gradient-to-br from-teal-900 via-teal-800 to-navy-900 px-6 py-8 text-teal-50 sm:px-10">
                <div class="pointer-events-none absolute -right-8 top-0 h-32 w-32 rounded-full bg-coral-500/20 blur-2xl es-float"></div>
                <p class="es-kicker text-coral-300/90">{{ $pageEyebrow }}</p>
                <h1 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">{{ $pageTitle }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-teal-50">{{ $pageIntro }}</p>
                @if ($sent)
                    <p role="status" class="mt-4 inline-flex rounded-full bg-white/15 px-3 py-1 text-sm font-medium text-teal-50">
                        {{ $flashMessage }}
                    </p>
                @endif
            </div>

            <form wire:submit="submit" class="relative space-y-5 px-6 py-8 sm:px-10">
                <div hidden aria-hidden="true">
                    <label for="companyWebsite">Company website</label>
                    <input
                        id="companyWebsite"
                        type="text"
                        wire:model="companyWebsite"
                        tabindex="-1"
                        autocomplete="off"
                    >
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="es-field">
                        <label for="contact-name" class="es-label">Name</label>
                        <input
                            id="contact-name"
                            type="text"
                            wire:model="name"
                            autocomplete="name"
                            class="es-control"
                            required
                        >
                        @error('name') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="es-field">
                        <label for="contact-email" class="es-label">Email</label>
                        <input
                            id="contact-email"
                            type="email"
                            wire:model="email"
                            autocomplete="email"
                            class="es-control"
                            required
                        >
                        @error('email') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="es-field">
                    <label for="contact-topic" class="es-label">Topic</label>
                    <select
                        id="contact-topic"
                        wire:model="topic"
                        class="es-control"
                    >
                        @foreach ($topicOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('topic') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>

                <div class="es-field">
                    <label for="contact-message" class="es-label">Message</label>
                    <textarea
                        id="contact-message"
                        wire:model="message"
                        rows="6"
                        class="es-control"
                        required
                    ></textarea>
                    @error('message') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>

                <x-ui.ripple-button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">{{ $submitLabel }}</span>
                    <span wire:loading wire:target="submit">{{ $submittingLabel }}</span>
                </x-ui.ripple-button>
            </form>
        </section>

        <aside class="space-y-6">
            <x-ui.surface>
                <p class="es-kicker">{{ $officeLabel }}</p>
                <p class="mt-3 text-sm leading-relaxed text-slate-700 dark:text-slate-300">{{ $officeHours }}</p>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $responseSla }}</p>
                @if ($contactEmail !== '')
                    <p class="mt-4 text-sm font-medium text-teal-800 dark:text-teal-200">{{ $contactEmail }}</p>
                @endif
            </x-ui.surface>

            @if (filled($gmailUrl) && filled($mailtoUrl))
                <x-ui.surface>
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Prefer your own inbox?</p>
                    <div class="mt-4">
                        <x-ui.mail-actions
                            :gmail-url="$gmailUrl"
                            :mailto-url="$mailtoUrl"
                            :gmail-label="$gmailLabel"
                            :mailto-label="$emailAppLabel"
                        />
                    </div>
                </x-ui.surface>
            @endif
        </aside>
    </div>
</div>
