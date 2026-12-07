@php
    $dispatchClaim = $dispatchClaim ?? false;
    $claimRegistrationId = $claimRegistrationId ?? null;
    $minutes = intdiv((int) $seconds, 60);
    $remain = (int) $seconds % 60;
    $initial = $minutes.'m '.str_pad((string) $remain, 2, '0', STR_PAD_LEFT).'s';
@endphp

<div
    class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-100"
    role="status"
    x-data="{
        seconds: {{ (int) $seconds }},
        label() {
            const minutes = Math.floor(this.seconds / 60);
            const remain = this.seconds % 60;
            return minutes + 'm ' + String(remain).padStart(2, '0') + 's';
        },
        init() {
            const timer = window.setInterval(() => {
                if (this.seconds > 0) {
                    this.seconds -= 1;
                }
                if (this.seconds <= 0) {
                    window.clearInterval(timer);
                    $wire.$refresh();
                }
            }, 1000);
        },
    }"
>
    <p class="font-semibold">{{ \App\Constants\WaitlistConstant::LABEL_CLAIM_WINDOW }}</p>
    <p class="mt-1 tabular-nums" x-text="label()">{{ $initial }}</p>
    @if (! empty($dispatchClaim))
        <button type="button" class="es-btn es-btn-primary mt-3 w-full" x-on:click="$dispatch('request-claim')">
            {{ \App\Constants\WaitlistConstant::LABEL_CLAIM }}
        </button>
    @elseif ($claimRegistrationId !== null)
        <button type="button" class="es-btn es-btn-primary mt-3 w-full" wire:click="claim({{ (int) $claimRegistrationId }})" wire:loading.attr="disabled" wire:target="claim">
            <span wire:loading.remove wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIM }}</span>
            <span wire:loading wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIMING }}</span>
        </button>
    @else
        <button type="button" class="es-btn es-btn-primary mt-3 w-full" wire:click="claim" wire:loading.attr="disabled" wire:target="claim">
            <span wire:loading.remove wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIM }}</span>
            <span wire:loading wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIMING }}</span>
        </button>
    @endif
        <span wire:loading.remove wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIM }}</span>
        <span wire:loading wire:target="claim">{{ \App\Constants\WaitlistConstant::LABEL_CLAIMING }}</span>
    </button>
</div>
