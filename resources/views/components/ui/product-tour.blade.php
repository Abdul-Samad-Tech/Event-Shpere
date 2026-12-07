@props([
    'role' => 'participant',
    'steps' => [],
])

@php
    $prefix = \App\Constants\ProductTourConstant::STORAGE_PREFIX.$role.'-';
    $stepsJson = json_encode(
        array_map(
            fn (array $step): array => [
                'target' => $step['target'],
                'title' => __($step['title']),
                'body' => __($step['body']),
            ],
            $steps,
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG,
    );
@endphp

<div
    x-data="{
        open: false,
        i: 0,
        rect: null,
        placedFor: -1,
        steps: {{ $stepsJson }},
        keys: {
            dismissed: @js($prefix.\App\Constants\ProductTourConstant::KEY_DISMISSED),
            seen: @js($prefix.\App\Constants\ProductTourConstant::KEY_SEEN),
            skip: @js($prefix.\App\Constants\ProductTourConstant::KEY_SKIP),
        },
        init() {
            if (!this.steps.length) { return; }
            if (localStorage.getItem(this.keys.dismissed) || localStorage.getItem(this.keys.seen) || sessionStorage.getItem(this.keys.skip)) { return; }
            this._onMove = () => this.place();
            window.addEventListener('resize', this._onMove);
            window.addEventListener('scroll', this._onMove, true);
            this._mo = new MutationObserver(() => this.place());
            this._mo.observe(document.body, { childList: true, subtree: true });
            this.open = true;
            this.place();
            this.$nextTick(() => this.$refs.panel?.focus());
        },
        destroy() {
            window.removeEventListener('resize', this._onMove);
            window.removeEventListener('scroll', this._onMove, true);
            this._mo?.disconnect();
        },
        findTarget(selector) {
            if (!selector) { return null; }
            for (const part of selector.split('|')) {
                const el = document.querySelector(part.trim());
                if (!el) { continue; }
                const r = el.getBoundingClientRect();
                const style = getComputedStyle(el);
                if (r.width > 0 && r.height > 0 && style.visibility !== 'hidden' && style.display !== 'none') {
                    return el;
                }
            }
            return null;
        },
        place() {
            if (!this.open) { return; }
            const step = this.steps[this.i];
            const el = step ? this.findTarget(step.target) : null;
            if (!el) { this.rect = null; return; }
            if (this.placedFor !== this.i) {
                this.placedFor = this.i;
                el.scrollIntoView({
                    block: 'nearest',
                    inline: 'nearest',
                    behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                });
            }
            const r = el.getBoundingClientRect();
            this.rect = { top: r.top, left: r.left, width: r.width, height: r.height };
        },
        cardStyle() {
            if (!this.rect) { return ''; }
            const pad = 16;
            const gap = 14;
            const cardW = Math.min(340, window.innerWidth - pad * 2);
            const estH = 230;
            let top = this.rect.top + this.rect.height + gap;
            if (top + estH > window.innerHeight - pad) {
                top = this.rect.top - estH - gap;
            }
            top = Math.max(pad, Math.min(top, window.innerHeight - estH - pad));
            let left = this.rect.left + this.rect.width / 2 - cardW / 2;
            left = Math.max(pad, Math.min(left, window.innerWidth - cardW - pad));
            return `top:${Math.round(top)}px;left:${Math.round(left)}px;width:${cardW}px;`;
        },
        go(i) {
            this.i = Math.max(0, Math.min(i, this.steps.length - 1));
            this.place();
            this.$nextTick(() => this.$refs.panel?.focus());
        },
        next() {
            if (this.i < this.steps.length - 1) {
                this.go(this.i + 1);
            } else {
                this.finish();
            }
        },
        prev() {
            this.go(this.i - 1);
        },
        skip() {
            sessionStorage.setItem(this.keys.skip, '1');
            this.open = false;
        },
        never() {
            localStorage.setItem(this.keys.dismissed, '1');
            this.open = false;
        },
        finish() {
            localStorage.setItem(this.keys.seen, '1');
            this.open = false;
        },
        onKey(event) {
            if (event.key === 'Escape') { this.skip(); }
            if (event.key === 'ArrowRight') { event.preventDefault(); this.next(); }
            if (event.key === 'ArrowLeft') { event.preventDefault(); this.prev(); }
        },
    }"
    x-show="open"
    x-cloak
    class="es-tour"
    role="dialog"
    aria-modal="false"
    :aria-label="steps[i] ? steps[i].title : ''"
    @keydown.window="onKey($event)"
>
    <div
        x-show="rect"
        class="es-tour-spot"
        :style="rect ? `top:${rect.top - 6}px;left:${rect.left - 6}px;width:${rect.width + 12}px;height:${rect.height + 12}px;` : ''"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        class="es-tour-scrim"
        :class="rect ? '' : 'is-dim'"
        aria-hidden="true"
        @click="skip()"
    ></div>

    <div
        x-ref="panel"
        x-show="open && steps[i]"
        x-transition
        class="es-tour-card"
        :class="rect ? 'is-anchored' : 'is-center'"
        :style="rect ? cardStyle() : ''"
        tabindex="-1"
    >
        <div class="es-tour-meta">
            <span class="es-tour-count" x-text="(i + 1) + ' / ' + steps.length"></span>
        </div>
        <h2 class="es-tour-title" x-text="steps[i] ? steps[i].title : ''"></h2>
        <p class="es-tour-body" x-text="steps[i] ? steps[i].body : ''"></p>
        <div class="es-tour-actions">
            <button type="button" class="es-tour-skip" @click="skip()">
                {{ __('Skip') }}
            </button>
            <span class="es-tour-spacer"></span>
            <button
                type="button"
                class="es-tour-ghost"
                x-show="i < steps.length - 1"
                @click="never()"
            >
                {{ __("Don't show again") }}
            </button>
            <button type="button" class="es-tour-next" @click="next()">
                <span x-text="i < steps.length - 1 ? @js(__('Next')) : @js(__('Done'))"></span>
            </button>
        </div>
    </div>
</div>
