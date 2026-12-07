<div class="es-page">
    <x-ui.page-header
        kicker="Step {{ $step }} of {{ \App\Constants\OnboardingConstant::STEP_COUNT }}"
        title="{{ \App\Constants\OnboardingConstant::LABEL_TITLE }}"
        lede="Tell us a little, or skip and decide later."
    />

    <div class="mt-6 flex gap-2" aria-hidden="true">
        @for ($index = 1; $index <= \App\Constants\OnboardingConstant::STEP_COUNT; $index++)
            <span @class([
                'h-1.5 flex-1 rounded-es',
                'bg-coral-600' => $index <= $step,
                'bg-slate-200 dark:bg-slate-700' => $index > $step,
            ])></span>
        @endfor
    </div>

    <form class="mt-8 max-w-xl" wire:submit="{{ $step === \App\Constants\OnboardingConstant::STEP_CONFIRM ? 'finish' : 'next' }}">
        @if ($step === \App\Constants\OnboardingConstant::STEP_INTERESTS)
            <fieldset>
                <legend class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\OnboardingConstant::LABEL_INTERESTS }}</legend>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\OnboardingConstant::LABEL_INTERESTS_LEDE }}</p>
                <div class="mt-5 grid gap-3">
                    @forelse ($categories as $category)
                        <label class="flex cursor-pointer items-center gap-3 rounded-es border border-slate-200 bg-white px-4 py-3 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-coral-600 dark:border-slate-700 dark:bg-slate-900">
                            <input
                                type="checkbox"
                                value="{{ $category->id }}"
                                wire:model="categoryIds"
                                class="size-4 accent-coral-600"
                            >
                            <span class="text-sm font-medium text-navy-900 dark:text-teal-50">{{ $category->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">{{ \App\Constants\OnboardingConstant::LABEL_NONE }}</p>
                    @endforelse
                </div>
                @error('categoryIds.*')
                    <p class="mt-2 text-sm text-coral-700 dark:text-coral-300">{{ $message }}</p>
                @enderror
            </fieldset>
        @endif

        @if ($step === \App\Constants\OnboardingConstant::STEP_TIME)
            <fieldset>
                <legend class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\OnboardingConstant::LABEL_TIME }}</legend>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\OnboardingConstant::LABEL_TIME_LEDE }}</p>
                <div class="mt-5 grid gap-3">
                    @foreach (\App\Constants\RecommendationConstant::BUCKET_LABELS as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-es border border-slate-200 bg-white px-4 py-3 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-coral-600 dark:border-slate-700 dark:bg-slate-900">
                            <input
                                type="radio"
                                name="bucket"
                                value="{{ $value }}"
                                wire:model="bucket"
                                class="size-4 accent-coral-600"
                            >
                            <span class="text-sm font-medium text-navy-900 dark:text-teal-50">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @if ($step === \App\Constants\OnboardingConstant::STEP_CONFIRM)
            <div>
                <h2 class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\OnboardingConstant::LABEL_CONFIRM }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\OnboardingConstant::LABEL_CONFIRM_LEDE }}</p>
                <div class="mt-5 rounded-es border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                    @if ($picked->isEmpty())
                        <p class="text-sm text-slate-500">{{ \App\Constants\OnboardingConstant::LABEL_NONE }}</p>
                    @else
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($picked as $category)
                                <li class="es-chip">{{ $category->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-3 text-sm text-navy-900 dark:text-teal-50">{{ $bucketLabel }}</p>
                </div>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap items-center gap-3">
            @if ($step > \App\Constants\OnboardingConstant::STEP_INTERESTS)
                <button type="button" wire:click="back" class="es-btn es-btn-outline">
                    {{ \App\Constants\OnboardingConstant::LABEL_BACK }}
                </button>
            @endif
            <button type="submit" class="es-btn es-btn-primary">
                {{ $step === \App\Constants\OnboardingConstant::STEP_CONFIRM ? \App\Constants\OnboardingConstant::LABEL_FINISH : \App\Constants\OnboardingConstant::LABEL_NEXT }}
            </button>
            <button type="button" wire:click="skip" class="es-btn es-btn-ghost">
                {{ \App\Constants\OnboardingConstant::LABEL_SKIP }}
            </button>
        </div>
    </form>
</div>
