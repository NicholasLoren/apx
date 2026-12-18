// Cookie consent (D-17, docs/06-privacy.md §6).
// Necessary cookies always run. Optional categories stay off until the visitor
// opts in; rejecting is as easy as accepting, and nothing is pre-ticked.
// The choice lives in a first-party cookie the server can read too
// (App\Support\CookieConsent).
//
// Optional scripts are written as inert templates and switched on here:
//   <script type="text/plain" data-consent="analytics" src="…"></script>
// Other code can ask:  window.apxConsent.allows('analytics')
// or listen for:       window.addEventListener('apx:consent', e => e.detail)
// A page control can switch one category on: dispatch 'apx-consent-grant' with the category.

function readCookie(name) {
    const hit = document.cookie.split('; ').find((c) => c.startsWith(name + '='));
    if (!hit) return null;
    try {
        return JSON.parse(decodeURIComponent(hit.slice(name.length + 1)));
    } catch (_) {
        return null;
    }
}

function activate(choices) {
    document.querySelectorAll('script[type="text/plain"][data-consent]').forEach((tpl) => {
        if (!choices[tpl.dataset.consent]) return;
        const s = document.createElement('script');
        for (const { name, value } of tpl.attributes) {
            if (name !== 'type' && name !== 'data-consent') s.setAttribute(name, value);
        }
        s.text = tpl.text;
        tpl.replaceWith(s);
    });
}

export function cookieConsent({ cookie, version, days, categories }) {
    const stored = readCookie(cookie);
    const valid = stored && stored.v === version ? stored : null;
    const blank = Object.fromEntries(categories.map((c) => [c, false]));

    window.apxConsent = {
        allows: (category) => Boolean(readCookie(cookie)?.v === version && readCookie(cookie)?.[category]),
    };
    if (valid) activate(valid);

    return {
        open: !valid,
        customise: false,
        gpc: navigator.globalPrivacyControl === true,
        choices: { ...blank, ...(valid ?? {}) },

        init() {
            // Do not let the bar hide the end of the page on small screens.
            this.$watch('open', () => this.$nextTick(() => this.pad()));
            this.pad();
        },
        pad() {
            // On phones the bar spans the width; elsewhere it floats in a corner.
            const phone = window.matchMedia('(max-width: 639px)').matches;
            document.body.style.paddingBottom = this.open && phone ? `${this.$refs.panel?.offsetHeight ?? 0}px` : '';
        },
        // One category switched on from the page itself (e.g. "Show the map"); the rest stay as chosen.
        grant(category) {
            if (categories.includes(category)) this.save({ ...this.choices, [category]: true });
        },
        acceptAll() { this.save(Object.fromEntries(categories.map((c) => [c, true]))); },
        rejectAll() { this.save({ ...blank }); },
        saveChoices() { this.save({ ...this.choices }); },
        reopen() {
            this.customise = true;
            this.open = true;
            this.$nextTick(() => this.$refs.panel?.querySelector('input:not([disabled]), button')?.focus());
        },
        save(choices) {
            const value = { v: version, ...choices, at: new Date().toISOString() };
            const secure = location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = `${cookie}=${encodeURIComponent(JSON.stringify(value))}; Max-Age=${days * 86400}; Path=/; SameSite=Lax${secure}`;
            // A script that already ran cannot be unloaded: withdrawing consent reloads the page.
            const withdrawn = categories.some((c) => this.choices[c] && !choices[c]);
            this.choices = { ...blank, ...choices };
            if (withdrawn) { location.reload(); return; }
            this.open = false;
            this.customise = false;
            activate(this.choices);
            window.dispatchEvent(new CustomEvent('apx:consent', { detail: { ...this.choices } }));
        },
    };
}
