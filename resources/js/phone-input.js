// <x-ui.phone-input>: a country picker with flags and dialling codes, and the number,
// formatted as it is typed. Livewire gets one value in international form (+256772123456)
// through x-modelable. libphonenumber-js and the flags load when the field first appears.
export function phoneInput({ countries, preferred = [], country = 'UG', id }) {
    let lib = null;
    const byCode = Object.fromEntries(countries.map((c) => [c.code, c]));

    return {
        value: '',
        country,
        national: '',
        open: false,
        query: '',
        active: 0,
        flags: {},
        problem: '',

        async init() {
            const [l, f] = await Promise.all([import('libphonenumber-js/min'), import('./phone-flags')]);
            lib = l;
            this.flags = f.flags;
            this.read(this.value);
            this.$watch('value', (v) => {
                if (v !== this.e164()) this.read(v);
            });
        },

        get current() {
            return byCode[this.country] ?? { code: this.country, name: this.country, dial: '' };
        },

        // Preferred countries first, then the rest; filtered by name, code or dialling code.
        get list() {
            const q = this.query.trim().toLowerCase().replace(/^\+/, '');
            const match = (c) => !q || c.name.toLowerCase().includes(q) || c.code.toLowerCase() === q || String(c.dial).startsWith(q);
            const top = preferred.map((k) => byCode[k]).filter((c) => c && match(c));
            const rest = countries.filter((c) => !preferred.includes(c.code) && match(c));
            return [...top.map((c) => ({ ...c, top: true })), ...rest];
        },

        read(v) {
            if (!v || !lib) {
                if (!v) this.national = '';
                return;
            }
            const n = lib.parsePhoneNumberFromString(v);
            if (n) {
                if (n.country) this.country = n.country;
                this.national = n.formatNational();
            } else {
                this.national = v;
            }
        },

        e164() {
            const digits = this.national.replace(/[^\d+]/g, '');
            if (!digits) return '';
            if (!lib) return digits;
            const n = digits.startsWith('+') ? lib.parsePhoneNumberFromString(digits) : lib.parsePhoneNumberFromString(digits, this.country);
            return n ? n.number : (digits.startsWith('+') ? digits : `+${this.current.dial}${digits.replace(/^0/, '')}`);
        },

        type(e) {
            let text = e.target.value;
            if (lib) {
                // Typing or pasting "+44 …" switches the country.
                if (text.trim().startsWith('+')) {
                    const n = lib.parsePhoneNumberFromString(text);
                    if (n?.country) {
                        this.country = n.country;
                        text = n.formatNational();
                    }
                } else if (!/[\s()-]$/.test(text) && e.inputType !== 'deleteContentBackward') {
                    text = new lib.AsYouType(this.country).input(text);
                }
            }
            this.national = text;
            e.target.value = text;
            this.problem = '';
            this.value = this.e164();
        },

        check() {
            if (!lib || !this.national.trim()) return (this.problem = '');
            const n = lib.parsePhoneNumberFromString(this.national, this.country);
            this.problem = n && n.isValid() ? '' : `Check the number: it does not look like a ${this.current.name} number.`;
        },

        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.query = '';
            this.active = Math.max(0, this.list.findIndex((c) => c.code === this.country));
            this.$nextTick(() => {
                document.getElementById(`${id}-search`)?.focus();
                this.scrollToActive();
            });
        },
        close(focus = true) {
            this.open = false;
            if (focus) document.getElementById(`${id}-country`)?.focus();
        },
        pick(c) {
            this.country = c.code;
            this.close(false);
            this.value = this.e164();
            this.$nextTick(() => document.getElementById(id)?.focus());
        },
        move(by) {
            const n = this.list.length;
            if (!n) return;
            this.active = (this.active + by + n) % n;
            this.$nextTick(() => this.scrollToActive());
        },
        scrollToActive() {
            document.getElementById(`${id}-opt-${this.active}`)?.scrollIntoView({ block: 'nearest' });
        },
    };
}
