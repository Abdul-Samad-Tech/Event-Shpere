@extends('layouts.eventsphere')

@section('title', \App\Constants\DesignLabConstant::LABEL_TITLE.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <div
        class="es-lab es-page"
        x-data="{ active: 'quiet' }"
    >
        <header class="max-w-3xl">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-coral-600 dark:text-coral-300">{{ \App\Constants\AppConstant::APP_NAME }}</p>
            <h1 class="mt-2 font-display text-3xl text-navy-900 dark:text-teal-50 sm:text-4xl">{{ \App\Constants\DesignLabConstant::LABEL_TITLE }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignLabConstant::LABEL_LEDE }}</p>
        </header>

        <div class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="{{ \App\Constants\DesignLabConstant::LABEL_TITLE }}">
            @foreach (\App\Constants\DesignLabConstant::VARIANTS as $variant)
                <button
                    type="button"
                    role="tab"
                    class="rounded-full px-4 py-2 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 motion-reduce:transition-none"
                    :class="active === '{{ $variant['id'] }}' ? 'bg-navy-900 text-white dark:bg-teal-100 dark:text-navy-900' : 'bg-white text-navy-900 ring-1 ring-navy-900/15 dark:bg-slate-900 dark:text-teal-50 dark:ring-white/15'"
                    :aria-selected="(active === '{{ $variant['id'] }}').toString()"
                    @click="active = '{{ $variant['id'] }}'"
                >
                    {{ $variant['label'] }}
                </button>
            @endforeach
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            @foreach (\App\Constants\DesignLabConstant::VARIANTS as $variant)
                <article
                    class="es-lab-pane"
                    :class="active === '{{ $variant['id'] }}' && 'is-active'"
                >
                    <h2 class="font-display text-xl text-navy-900 dark:text-teal-50">{{ $variant['label'] }}</h2>
                    <p class="mt-1 mb-3 text-sm text-slate-600 dark:text-slate-300">{{ $variant['note'] }}</p>
                    @include('design-lab.sample', ['variant' => $variant['id']])
                </article>
            @endforeach
        </div>

        <section class="mt-10" aria-labelledby="lab-bento">
            <h2 id="lab-bento" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignLabConstant::LABEL_FOUNDATION }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignLabConstant::LABEL_FOUNDATION_NOTE }}</p>
            <x-ui.bento-grid class="mt-4">
                <x-ui.bento-card size="hero" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_HERO }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignLabConstant::EVENTS[0]['title'] }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="wide" tone="quiet" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_WIDE }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignLabConstant::EVENTS[1]['title'] }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="tall" tone="quiet" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_TALL }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignLabConstant::EVENTS[2]['title'] }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="sm" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_SM }}</p>
                </x-ui.bento-card>
            </x-ui.bento-grid>
        </section>
    </div>
@endsection
