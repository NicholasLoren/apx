import { t } from './text';
// <x-ui.number-input> and <x-ui.money-input>: type 1250000.5 and see "1,250,000.5"
// with the separators chosen in Settings. Livewire gets the plain number ("1250000.5")
// through x-modelable, so validation and storage never see the formatting.
export function numberInput({ decimals = null, thousands = ',', decimal = '.', negative = false, grouping = true } = {}) {
    const keep = (ch) => /\d/.test(ch) || ch === decimal || ch === '-';

    return {
        value: '',
        shown: '',
        note: '',

        init() {
            this.shown = this.fromModel(this.value);
            // Livewire may set the value (reset, load): show it formatted unless it is what is typed.
            this.$watch('value', (v) => {
                if (this.raw(this.shown) !== String(v ?? '')) this.shown = this.fromModel(v);
            });
        },

        // A plain number from Livewire ("1250000.5", always with a dot) -> shown text.
        // Only values from Livewire go through here: typed text never does, because with
        // "." as the thousands separator "1.250" typed means one thousand two hundred and fifty.
        fromModel(v) {
            let text = String(v ?? '');
            if (/^-?\d+(\.\d+)?$/.test(text)) text = text.replace('.', decimal);
            return this.display(text, false);
        },

        // "1,250,000.5" (or what is being typed) -> "1250000.5"
        raw(text) {
            const p = this.parts(text);
            if (!p.int && !p.frac) return '';
            return (p.neg ? '-' : '') + (p.int || '0') + (p.frac ? '.' + p.frac : '');
        },

        parts(text) {
            text = String(text ?? '');
            // A dot typed where the decimal separator is a comma still means "decimal" if dots are not used for thousands.
            if (decimal !== '.' && thousands !== '.') text = text.replace('.', decimal);
            const neg = negative && text.trim().startsWith('-');
            const at = text.indexOf(decimal);
            const int = (at < 0 ? text : text.slice(0, at)).replace(/\D/g, '').replace(/^0+(?=\d)/, '');
            let frac = at < 0 ? '' : text.slice(at + 1).replace(/\D/g, '');
            if (decimals !== null) frac = frac.slice(0, decimals);
            return { neg, int, frac, point: at >= 0 && decimals !== 0 };
        },

        display(text, typing = true) {
            const p = this.parts(text);
            if (!p.int && !p.frac && !p.point) return p.neg && typing ? '-' : '';
            const grouped = grouping ? (p.int || '0').replace(/\B(?=(\d{3})+(?!\d))/g, thousands) : p.int || '0';
            const tail = p.frac || (typing && p.point) ? decimal + p.frac : '';
            return (p.neg ? '-' : '') + grouped + tail;
        },

        // Whole numbers take no decimal point, and a number takes only one: otherwise the
        // point would vanish and the digits after it join the whole part (2019.5 -> 20195).
        guard(e) {
            const point = e.key === decimal || (e.key === '.' && thousands !== '.');
            if (!point || e.ctrlKey || e.metaKey) return;
            const el = e.target;
            const kept = el.value.slice(0, el.selectionStart ?? 0) + el.value.slice(el.selectionEnd ?? 0);
            if (decimals === 0 || kept.includes(decimal)) {
                e.preventDefault();
                this.note = decimals === 0 ? t('Whole numbers only: no decimals here.') : t('The number already has a decimal point.');
            }
        },

        type(e) {
            this.note = '';
            const el = e.target;
            const before = el.value;
            // Remember how many meaningful characters sit left of the caret, then put it back there.
            const caret = [...before.slice(0, el.selectionStart ?? before.length)].filter(keep).length;
            this.shown = this.display(before);
            el.value = this.shown;
            let pos = 0;
            for (let seen = 0; pos < this.shown.length && seen < caret; pos++) {
                if (keep(this.shown[pos])) seen++;
            }
            el.setSelectionRange(pos, pos);
            this.value = this.raw(this.shown);
        },

        blur() {
            this.note = '';
            this.shown = this.display(this.shown, false);
            this.$refs.input.value = this.shown;
        },

        step(by) {
            const n = Number(this.raw(this.shown) || 0) + by;
            if (!negative && n < 0) return;
            this.value = String(decimals === null ? n : Number(n.toFixed(decimals)));
            this.shown = this.fromModel(this.value);
        },
    };
}
