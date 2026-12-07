const RECENT_KEY = 'eventsphere-command-recent';
const RECENT_LIMIT = 5;

export const registerCommandPalette = () => {
    window.Alpine.data('commandPalette', () => ({
        open: false,
        active: 0,
        recent: [],
        init() {
            this.recent = this.readRecent();
            window.addEventListener('livewire:navigated', () => this.close());
        },
        readRecent() {
            try {
                const stored = JSON.parse(window.localStorage.getItem(RECENT_KEY) || '[]');

                return Array.isArray(stored) ? stored.filter((item) => typeof item === 'string').slice(0, RECENT_LIMIT) : [];
            } catch {
                return [];
            }
        },
        show() {
            this.open = true;
            this.active = 0;
            this.$nextTick(() => {
                this.$refs.input?.focus();
                this.paint();
            });
        },
        close() {
            this.open = false;
        },
        onKey(event) {
            if (event.repeat) {
                return;
            }

            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                if (this.open) {
                    this.close();
                } else {
                    this.show();
                }

                return;
            }

            if (!this.open) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                this.close();

                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const items = [this.$refs.input, ...this.items()].filter((item) => item && item.getClientRects().length > 0);

            if (items.length === 0) {
                return;
            }

            event.preventDefault();
            const index = items.indexOf(document.activeElement);
            const next = event.shiftKey
                ? items[index <= 0 ? items.length - 1 : index - 1]
                : items[(index + 1) % items.length];
            next.focus();
        },
        items() {
            return [...this.$root.querySelectorAll('[data-cmd-item]')];
        },
        move(step) {
            const items = this.items();

            if (items.length === 0) {
                return;
            }

            this.active = (this.active + step + items.length) % items.length;
            this.paint();
        },
        select(item) {
            const items = this.items();
            const index = items.indexOf(item);

            if (index >= 0) {
                this.active = index;
                this.paint();
            }
        },
        paint() {
            this.items().forEach((item, index) => {
                const selected = index === this.active;
                item.setAttribute('aria-selected', selected ? 'true' : 'false');

                if (selected) {
                    item.scrollIntoView({ block: 'nearest' });
                }
            });
        },
        choose() {
            this.items()[this.active]?.click();
        },
        remember() {
            const value = (this.$refs.input?.value || '').trim();

            if (value === '') {
                return;
            }

            this.recent = [value, ...this.recent.filter((item) => item !== value)].slice(0, RECENT_LIMIT);
            window.localStorage.setItem(RECENT_KEY, JSON.stringify(this.recent));
            this.close();
        },
        applyRecent(term) {
            this.$wire.set('query', term);
            this.active = 0;
            this.$refs.input?.focus();
        },
    }));
};
