import { loadMotion } from './load';
import { motionPreset } from './presets';
import { prefersReducedMotion } from './reduced';

const swipeSpring = motionPreset.expressive.spring;
const sheetSpring = motionPreset.standard.spring;
const pullSpring = motionPreset.subtle.spring;

/** Mirrors App\Constants\GestureConstant timing values. */
export const gestureConfig = {
    vibrateMs: 40,
    vibrateSuccessMs: 28,
    longPressMs: 480,
    swipeDistance: 90,
    pullDistance: 64,
    pullMax: 96,
    swipeTabPx: 64,
};

export const haptic = (pattern = gestureConfig.vibrateMs) => {
    if (prefersReducedMotion()) {
        return;
    }

    if (typeof navigator.vibrate !== 'function') {
        return;
    }

    try {
        navigator.vibrate(pattern);
    } catch {
        // Feature detection still fails on some locked-down browsers.
    }
};

export const hasSeenHint = (key) => {
    if (!key) {
        return true;
    }

    try {
        return window.localStorage.getItem(key) === '1';
    } catch {
        return true;
    }
};

export const markHintSeen = (key) => {
    if (!key) {
        return;
    }

    try {
        window.localStorage.setItem(key, '1');
    } catch {
        // Private mode can reject writes; the hint simply stays available.
    }
};

export const registerGestures = (Alpine) => {
    Alpine.data('gestureHint', (storageKey) => ({
        visible: false,
        init() {
            this.visible = !hasSeenHint(storageKey);
        },
        dismiss() {
            markHintSeen(storageKey);
            this.visible = false;
        },
        consume() {
            if (!this.visible) {
                return;
            }

            this.dismiss();
        },
    }));

    Alpine.data('browseGestures', (options = {}) => ({
        pull: 0,
        pulling: false,
        refreshing: false,
        armed: false,
        startY: 0,
        reduced: false,
        pullDistance: options.pullDistance ?? gestureConfig.pullDistance,
        pullMax: options.pullMax ?? gestureConfig.pullMax,
        pullHintKey: options.pullHintKey ?? '',
        init() {
            this.reduced = prefersReducedMotion();
        },
        refresh() {
            this.refreshing = true;
            this.pull = 0;
            this.armed = false;
            haptic(gestureConfig.vibrateSuccessMs);
            markHintSeen(this.pullHintKey);
            this.$dispatch('gesture-hint-consume', { key: this.pullHintKey });
            this.$wire.$refresh();
            window.setTimeout(() => {
                this.refreshing = false;
            }, 420);
        },
        onPullStart(event) {
            if (event.pointerType === 'mouse' || window.scrollY > 8 || this.refreshing) {
                return;
            }

            this.pulling = true;
            this.startY = event.clientY;
            this.armed = false;
        },
        onPullMove(event) {
            if (!this.pulling) {
                return;
            }

            const next = Math.max(0, Math.min((event.clientY - this.startY) * 0.45, this.pullMax));

            if (!this.armed && next >= this.pullDistance) {
                this.armed = true;
                haptic(gestureConfig.vibrateMs);
            } else if (this.armed && next < this.pullDistance - 8) {
                this.armed = false;
            }

            this.pull = this.reduced ? Math.min(next, this.pullDistance) : next;
        },
        async onPullEnd() {
            if (!this.pulling) {
                return;
            }

            this.pulling = false;
            const release = this.pull >= this.pullDistance;
            const indicator = this.$refs.pull;

            if (release) {
                this.refresh();

                return;
            }

            if (!this.reduced && indicator && this.pull > 0) {
                const { animate } = await loadMotion();
                await animate(indicator, { y: 0, opacity: 0.35 }, pullSpring);
            }

            this.pull = 0;
            this.armed = false;
        },
        pullStyle() {
            if (this.pull <= 0) {
                return '';
            }

            const progress = Math.min(1, this.pull / this.pullDistance);

            return `transform: translate3d(0, ${this.pull * 0.35}px, 0); opacity: ${0.35 + progress * 0.65}`;
        },
    }));

    Alpine.data('filterSheet', () => ({
        sheetY: 0,
        sheetDrag: false,
        sheetStart: 0,
        reduced: false,
        async init() {
            this.reduced = prefersReducedMotion();
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$root.querySelector('[data-sheet-control]')?.focus());
            const panel = this.$refs.sheet;

            if (!panel || this.reduced) {
                return;
            }

            const { animate } = await loadMotion();
            await animate(panel, { y: [48, 0] }, sheetSpring);
        },
        destroy() {
            document.body.classList.remove('overflow-hidden');
        },
        sheetDown(event) {
            if (event.target.closest('[data-sheet-control]')) {
                return;
            }

            this.sheetDrag = true;
            this.sheetStart = event.clientY;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },
        sheetMove(event) {
            if (!this.sheetDrag || this.reduced) {
                return;
            }

            this.sheetY = Math.max(0, event.clientY - this.sheetStart);
        },
        async sheetUp() {
            if (!this.sheetDrag) {
                return;
            }

            this.sheetDrag = false;
            const panel = this.$refs.sheet;

            if (this.sheetY > 72) {
                this.sheetY = 0;
                haptic(gestureConfig.vibrateSuccessMs);
                this.$wire.set('filtersOpen', false);

                return;
            }

            if (panel && !this.reduced) {
                const { animate } = await loadMotion();
                await animate(panel, { y: 0 }, sheetSpring);
            }

            this.sheetY = 0;
        },
        trapSheet(event) {
            const items = [...this.$root.querySelectorAll('button, a, input, select, textarea')].filter((item) => item.getClientRects().length > 0);

            if (items.length === 0) {
                return;
            }

            const first = items[0];
            const last = items[items.length - 1];
            const active = document.activeElement;

            if (event.shiftKey && (active === first || !this.$root.contains(active))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && active === last) {
                event.preventDefault();
                first.focus();
            }
        },
        sheetStyle() {
            if (this.reduced || this.sheetY === 0) {
                return '';
            }

            return `transform: translate3d(0, ${this.sheetY}px, 0)`;
        },
    }));

    Alpine.data('discoverCard', (eventId, share, labels = {}, options = {}) => ({
        x: 0,
        dragging: false,
        startX: 0,
        reduced: false,
        swipeDistance: options.swipeDistance ?? gestureConfig.swipeDistance,
        hintKey: options.hintKey ?? '',
        init() {
            this.reduced = prefersReducedMotion();
        },
        down(event) {
            if (event.target.closest('[data-card-control]')) {
                return;
            }

            this.dragging = true;
            this.startX = event.clientX;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },
        move(event) {
            if (!this.dragging || this.reduced) {
                return;
            }

            this.x = event.clientX - this.startX;
        },
        async up() {
            if (!this.dragging) {
                return;
            }

            this.dragging = false;

            if (this.x >= this.swipeDistance) {
                await this.commit('save');

                return;
            }

            if (this.x <= -this.swipeDistance) {
                await this.commit('skip');

                return;
            }

            await this.settle();
        },
        async commit(action) {
            const card = this.$refs.card;
            haptic(gestureConfig.vibrateMs);
            markHintSeen(this.hintKey);
            this.$dispatch('gesture-hint-consume', { key: this.hintKey });

            if (!this.reduced && card) {
                const { animate } = await loadMotion();
                await animate(card, { x: this.x >= 0 ? 360 : -360, opacity: 0 }, swipeSpring);
            }

            if (action === 'save') {
                this.$wire.saveAndAdvance(eventId);
            } else {
                this.$wire.skipEvent(eventId);
            }
        },
        async settle() {
            const card = this.$refs.card;

            if (this.reduced || !card) {
                this.x = 0;

                return;
            }

            const { animate } = await loadMotion();
            await animate(card, { x: 0 }, swipeSpring);
            this.x = 0;
        },
        cardStyle() {
            if (this.reduced) {
                return '';
            }

            return `transform: translate3d(${this.x}px, 0, 0) rotate(${this.x / 28}deg)`;
        },
        hint() {
            if (this.x >= this.swipeDistance) {
                return labels.save || '';
            }

            if (this.x <= -this.swipeDistance) {
                return labels.skip || '';
            }

            return '';
        },
        async shareCard() {
            const payload = { title: share.title, text: share.title, url: share.url };

            if (typeof navigator.share === 'function') {
                try {
                    await navigator.share(payload);

                    return;
                } catch {
                    // Dismissing the share sheet falls through to copy.
                }
            }

            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(share.url);
            }
        },
    }));

    Alpine.data('eventCardActions', (eventId, share, labels = {}, options = {}) => ({
        open: false,
        timer: null,
        originX: 0,
        originY: 0,
        x: 0,
        dragging: false,
        captured: false,
        moved: false,
        reduced: false,
        labels,
        swipeDistance: options.swipeDistance ?? gestureConfig.swipeDistance,
        longPressMs: options.longPressMs ?? gestureConfig.longPressMs,
        bookmarkHintKey: options.bookmarkHintKey ?? '',
        longPressHintKey: options.longPressHintKey ?? '',
        init() {
            this.reduced = prefersReducedMotion();
        },
        pointerDown(event) {
            if (event.target.closest('[data-card-control]')) {
                return;
            }

            this.dragging = true;
            this.captured = false;
            this.moved = false;
            this.originX = event.clientX;
            this.originY = event.clientY;
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => {
                this.open = true;
                haptic(gestureConfig.vibrateMs);
                markHintSeen(this.longPressHintKey);
                this.$dispatch('gesture-hint-consume', { key: this.longPressHintKey });
            }, this.longPressMs);
        },
        pointerMove(event) {
            if (!this.dragging) {
                return;
            }

            const dx = event.clientX - this.originX;
            const dy = event.clientY - this.originY;

            if (Math.abs(dx) > 12 || Math.abs(dy) > 12) {
                window.clearTimeout(this.timer);
            }

            if (this.reduced) {
                return;
            }

            if (!this.captured && dx > 8 && Math.abs(dx) > Math.abs(dy)) {
                this.captured = true;
                event.currentTarget.setPointerCapture?.(event.pointerId);
            }

            this.x = dx > 0 ? Math.min(dx, 140) : 0;
        },
        async pointerUp() {
            window.clearTimeout(this.timer);

            if (!this.dragging) {
                return;
            }

            this.dragging = false;
            this.captured = false;
            const distance = this.x;

            if (distance >= this.swipeDistance) {
                this.moved = true;
                haptic(gestureConfig.vibrateSuccessMs);
                markHintSeen(this.bookmarkHintKey);
                this.$dispatch('gesture-hint-consume', { key: this.bookmarkHintKey });
                this.$wire.bookmark(eventId);
            } else if (distance > 8 || this.open) {
                this.moved = true;
            }

            await this.settle();
        },
        guardClick(event) {
            if (!this.moved) {
                return;
            }

            event.preventDefault();
            this.moved = false;
        },
        cardStyle() {
            if (this.reduced || this.x === 0) {
                return '';
            }

            return `transform: translate3d(${this.x}px, 0, 0)`;
        },
        async settle() {
            const card = this.$root;

            if (this.reduced || !card || this.x === 0) {
                this.x = 0;

                return;
            }

            const { animate } = await loadMotion();
            await animate(card, { x: 0 }, swipeSpring);
            this.x = 0;
        },
        toggle() {
            this.open = !this.open;
            markHintSeen(this.longPressHintKey);
            this.$dispatch('gesture-hint-consume', { key: this.longPressHintKey });
        },
        async shareNow() {
            const payload = { title: share.title, text: share.title, url: share.url };

            if (typeof navigator.share === 'function') {
                try {
                    await navigator.share(payload);
                    this.open = false;

                    return;
                } catch {
                    // The share sheet can be dismissed. The copy fallback still runs.
                }
            }

            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(share.url);
            }

            this.open = false;
        },
    }));

    Alpine.data('eventTabs', (tab, tabs, swipeMin = gestureConfig.swipeTabPx, options = {}) => ({
        tab,
        tabs,
        swipe: null,
        swipeMin,
        hintKey: options.hintKey ?? '',
        moveTab(step, focus = true) {
            const index = this.tabs.indexOf(this.tab);
            const next = (index + step + this.tabs.length) % this.tabs.length;
            this.tab = this.tabs[next];

            if (focus) {
                this.$nextTick(() => this.$root.querySelector('#tab-' + this.tab)?.focus());
            }
        },
        swipeStart(event) {
            if (window.matchMedia('(min-width: 1024px)').matches) {
                return;
            }

            const target = event.target;

            if (target instanceof Element && target.closest('a, button, input, textarea, select, label, [role="menu"]')) {
                return;
            }

            this.swipe = { x: event.clientX, y: event.clientY, id: event.pointerId };
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },
        swipeEnd(event) {
            if (!this.swipe || event.pointerId !== this.swipe.id) {
                return;
            }

            const dx = event.clientX - this.swipe.x;
            const dy = event.clientY - this.swipe.y;
            this.swipe = null;

            if (Math.abs(dx) < this.swipeMin || Math.abs(dx) < Math.abs(dy)) {
                return;
            }

            const rtl = document.documentElement.getAttribute('dir') === 'rtl';
            const forward = rtl ? dx > 0 : dx < 0;
            haptic(gestureConfig.vibrateSuccessMs);
            markHintSeen(this.hintKey);
            this.$dispatch('gesture-hint-consume', { key: this.hintKey });
            this.moveTab(forward ? 1 : -1, false);
        },
    }));
};
