// Sign-in screens: password field and email typo help. Purely in the browser (NFR-12).

// <x-ui.password-input>: show/hide, Caps Lock warning, and for new passwords
// a live check of the rule we enforce plus an advisory strength reading.
export function passwordField({ min = 8, meter = false } = {}) {
    return {
        value: '',
        shown: false,
        caps: false,
        get long() { return this.value.length >= min; },
        get strength() {
            if (!meter || !this.value) return 0;
            const kinds = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((r) => r.test(this.value)).length;
            const score = (this.value.length >= min ? 1 : 0) + (this.value.length >= 12 ? 1 : 0) + (kinds >= 3 ? 1 : 0);
            return Math.max(1, score); // 1 weak, 2 fair, 3 strong
        },
        get strengthLabel() { return ['', 'Weak', 'Fair', 'Strong'][this.strength]; },
        checkCaps(e) { this.caps = e.getModifierState?.('CapsLock') ?? false; },
    };
}

// Suggest a fix for common email domain typos ("gmial.com" -> "gmail.com").
const DOMAINS = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'icloud.com', 'live.com', 'proton.me'];

function distance(a, b) {
    const d = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
    for (let j = 1; j <= b.length; j++) d[0][j] = j;
    for (let i = 1; i <= a.length; i++) {
        for (let j = 1; j <= b.length; j++) {
            d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
        }
    }
    return d[a.length][b.length];
}

export function emailSuggest() {
    return {
        suggestion: '',
        check(value) {
            const [user, domain] = value.trim().toLowerCase().split('@');
            this.suggestion = '';
            if (!user || !domain || DOMAINS.includes(domain)) return;
            const best = DOMAINS.map((d) => [d, distance(domain, d)]).sort((a, b) => a[1] - b[1])[0];
            if (best[1] > 0 && best[1] <= 2) this.suggestion = `${user}@${best[0]}`;
        },
        apply(input) {
            input.value = this.suggestion;
            this.suggestion = '';
            input.focus();
        },
    };
}
