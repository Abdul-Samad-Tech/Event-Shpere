export const createVoiceRail = () => ({
    nudge(direction) {
        const rail = this.$refs.voices;
        if (!rail) {
            return;
        }

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        rail.scrollBy({
            left: direction * Math.max(rail.clientWidth * 0.8, 220),
            behavior: reduced ? 'auto' : 'smooth',
        });
    },
});

export const createEventRail = (initialTab) => ({
    tab: initialTab,
    setTab(next) {
        this.tab = next;
        this.$nextTick(() => {
            const rail = this.rail();
            if (rail) {
                rail.scrollLeft = 0;
            }
        });
    },
    rail() {
        return this.tab === 'live' ? this.$refs.live : this.$refs.soon;
    },
    nudge(direction) {
        const rail = this.rail();
        if (!rail) {
            return;
        }

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        rail.scrollBy({
            left: direction * Math.max(rail.clientWidth * 0.82, 220),
            behavior: reduced ? 'auto' : 'smooth',
        });
    },
});
