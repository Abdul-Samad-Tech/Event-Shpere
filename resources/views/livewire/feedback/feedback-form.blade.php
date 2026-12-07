<div class="es-card overflow-hidden">
    <div class="border-b border-teal-900/5 bg-gradient-to-r from-teal-900 to-navy-900 px-5 py-5 text-teal-50">
        <p class="es-kicker text-coral-300">{{ __(\App\Constants\FeedbackConstant::LABEL_KICKER) }}</p>
        <h2 class="mt-1 font-display text-xl font-semibold">{{ \App\Constants\UiConstant::LABEL_FEEDBACK }}</h2>
        <p class="mt-1 text-sm text-teal-50">{{ $event->title }}</p>
    </div>

    <div class="p-5 sm:p-6">
        @guest
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ __(\App\Constants\FeedbackConstant::LABEL_SIGN_IN) }}</p>
        @else
            @if ($flashMessage !== '')
                <p class="rounded-2xl bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:bg-teal-950/40 dark:text-teal-200">{{ $flashMessage }}</p>
            @elseif ($alreadySubmitted)
                <p class="rounded-2xl bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:bg-teal-950/40 dark:text-teal-200">{{ __(\App\Constants\FeedbackConstant::LABEL_ALREADY) }}</p>
            @elseif ($isWaitlisted)
                <p class="text-sm text-amber-700 dark:text-amber-300">{{ __(\App\Constants\FeedbackConstant::LABEL_WAITLIST) }}</p>
            @elseif (! $eventEnded)
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ __(\App\Constants\FeedbackConstant::LABEL_ENDED_ONLY) }}</p>
            @elseif (! $canSubmit)
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ __(\App\Constants\FeedbackConstant::LABEL_REGISTER_FIRST) }}</p>
            @endif

            @if ($canSubmit)
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ __(\App\Constants\FeedbackConstant::LABEL_PROMPT) }}</p>

                <div class="es-feedback-emojis mt-4" role="group" aria-label="{{ \App\Constants\UiConstant::LABEL_FEEDBACK }}">
                    @foreach ($emojis as $value => $emoji)
                        <button
                            type="button"
                            wire:click="pickEmoji({{ $value }})"
                            @class([
                                'es-feedback-emoji',
                                'is-active' => $rating === $value,
                            ])
                            aria-label="{{ \App\Constants\FeedbackConstant::emojiLabel($value) }}"
                            aria-pressed="{{ $rating === $value ? 'true' : 'false' }}"
                        >
                            <span aria-hidden="true">{{ $emoji }}</span>
                            <span class="es-feedback-emoji-label">{{ \App\Constants\FeedbackConstant::emojiLabel($value) }}</span>
                        </button>
                    @endforeach
                </div>
                @error('rating') <p class="mt-2 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror

                @if ($expanded)
                    <div class="mt-5" wire:key="feedback-expanded">
                        <p class="text-sm font-medium text-navy-900 dark:text-teal-50">{{ __(\App\Constants\FeedbackConstant::LABEL_EXPAND) }}</p>
                        <label class="es-label mt-3" for="feedback-comment">{{ __(\App\Constants\FeedbackConstant::LABEL_COMMENT) }}</label>
                        <textarea
                            id="feedback-comment"
                            wire:model="comment"
                            rows="4"
                            maxlength="2000"
                            placeholder="{{ __(\App\Constants\FeedbackConstant::LABEL_COMMENT_PLACEHOLDER) }}"
                            class="es-control mt-2"
                        ></textarea>
                        <p class="mt-1 text-right text-xs text-slate-500 dark:text-slate-400">{{ strlen($comment) }}/2000</p>
                        @error('comment') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror

                        <button
                            type="button"
                            wire:click="submit"
                            class="es-btn es-btn-primary mt-4"
                            wire:loading.attr="disabled"
                            x-press
                        >
                            <span wire:loading.remove wire:target="submit">{{ __(\App\Constants\FeedbackConstant::LABEL_SUBMIT) }}</span>
                            <span wire:loading wire:target="submit">{{ __(\App\Constants\FeedbackConstant::LABEL_SUBMITTING) }}</span>
                        </button>
                    </div>
                @endif
            @endif
        @endguest
    </div>
</div>
