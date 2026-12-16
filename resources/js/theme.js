// Light / dark switch. The choice is stored per browser; with no choice the
// system setting decides. A tiny inline script in the layout applies the
// stored theme before first paint, so there is no flash.
export function themeToggle() {
    return {
        dark: false,
        init() {
            this.dark = this.isDark();
        },
        isDark() {
            const t = document.documentElement.dataset.theme;
            return t ? t === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        },
        toggle(event) {
            const next = this.isDark() ? 'light' : 'dark';
            const apply = () => {
                document.documentElement.dataset.theme = next;
                this.dark = next === 'dark';
                try { localStorage.setItem('apx-theme', next); } catch (_) {}
            };
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!document.startViewTransition || reduce) { apply(); return; }

            const x = event?.clientX ?? window.innerWidth - 40;
            const y = event?.clientY ?? 20;
            const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
            document.startViewTransition(apply).ready.then(() => {
                document.documentElement.animate(
                    { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
                    { duration: 650, easing: 'cubic-bezier(.16,1,.3,1)', pseudoElement: '::view-transition-new(root)' },
                );
            });
        },
    };
}

// wire:navigate swaps in the next page's <html> attributes, which carry no
// theme (it lives in localStorage), so the stored choice would be lost and the
// system setting would take over. Put it back during the swap, before paint.
export function keepThemeAcrossNavigation() {
    const apply = () => {
        try {
            const t = localStorage.getItem('apx-theme');
            if (t) document.documentElement.dataset.theme = t;
        } catch (_) {}
    };
    document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(apply));
    document.addEventListener('livewire:navigated', apply);
}
