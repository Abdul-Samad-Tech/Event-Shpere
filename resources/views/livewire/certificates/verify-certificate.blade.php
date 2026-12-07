<div class="es-page">
    <div class="es-card overflow-hidden">
        <div class="relative overflow-hidden border-b border-teal-900/5 bg-gradient-to-br from-teal-900 via-teal-800 to-navy-900 px-6 py-8 text-teal-50 sm:px-10">
            <div class="pointer-events-none absolute -right-8 top-0 h-32 w-32 rounded-full bg-coral-500/20 blur-2xl es-float"></div>
            <p class="es-kicker text-coral-300/90">Authenticity</p>
            <h1 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Verify certificate</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-teal-50">Enter the code printed on the credential. A valid code reveals the official certificate instantly.</p>
        </div>

        <form wire:submit="verify" class="grid gap-4 px-6 py-6 sm:grid-cols-[1fr_auto] sm:items-end sm:px-10">
            <div class="es-field">
                <label class="es-label">Verification code</label>
                <input
                    type="text"
                    wire:model="code"
                    class="es-control uppercase tracking-[0.2em]"
                    placeholder="ABC123XYZ..."
                    autocomplete="off"
                >
                @error('code') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <x-ui.ripple-button type="submit" variant="primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verify">Verify certificate</span>
                <span wire:loading wire:target="verify">Checking…</span>
            </x-ui.ripple-button>
        </form>

        <div wire:loading.delay wire:target="verify" class="px-6 pb-6 sm:px-10">
            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-64 w-full rounded-2xl" />
        </div>

        @if ($searched)
            <div class="px-6 pb-10 sm:px-10" wire:loading.remove wire:target="verify">
                @if ($isValid)
                    <p class="es-chip es-chip-ok mb-5">
                        <span class="h-2 w-2 rounded-full bg-teal-500"></span>
                        Valid official certificate
                    </p>
                    <x-ui.certificate-board
                        :app-name="$appName"
                        :participant-name="$participantName"
                        :event-title="$eventTitle"
                        :venue="$venue"
                        :issued-at="$issuedAtLabel"
                        :verification-code="$verifiedCode"
                    />
                @else
                    <div class="rounded-2xl border border-coral-500/30 bg-coral-50 p-5 text-sm text-coral-800 dark:bg-coral-950/30 dark:text-coral-200">
                        <p class="font-semibold">Certificate not found</p>
                        <p class="mt-1">{{ $statusMessage }}</p>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
