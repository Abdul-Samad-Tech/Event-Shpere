<section class="es-card es-card-pad mt-8">
    <h2 class="font-display text-lg text-navy-900 dark:text-teal-50">{{ \App\Constants\AiConstant::LABEL_FAQ }}</h2>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ \App\Constants\AiConstant::LABEL_FAQ_LEDE }}</p>
    <form wire:submit="ask" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="es-field min-w-0 flex-1">
            <label class="es-label" for="event-faq-{{ $event->id }}">{{ \App\Constants\AiConstant::LABEL_ASK }}</label>
            <input
                id="event-faq-{{ $event->id }}"
                type="text"
                wire:model="question"
                maxlength="{{ \App\Constants\AiConstant::PROMPT_QUESTION_LIMIT }}"
                class="es-control"
            >
        </div>
        <button type="submit" class="es-btn es-btn-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500" wire:loading.attr="disabled" wire:target="ask">
            <span wire:loading.remove wire:target="ask">{{ \App\Constants\AiConstant::LABEL_ASK }}</span>
            <span wire:loading wire:target="ask">{{ \App\Constants\AiConstant::LABEL_ASKING }}</span>
        </button>
    </form>
    @error('question') <p class="mt-2 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
    @if ($error !== '')
        <p class="mt-3 text-sm font-medium text-coral-600" role="status">{{ $error }}</p>
    @endif
    @if ($answer !== '')
        <p class="mt-3 text-sm leading-relaxed text-slate-700 dark:text-slate-200" role="status">{{ $answer }}</p>
    @endif
</section>
