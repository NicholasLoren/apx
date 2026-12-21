import { t } from './text';
// Confirmation dialogs (APX UI · confirm-dialog): every `wire:confirm` and
// `wire:confirm.prompt` opens the Tailwind dialog instead of the browser's
// confirm() or prompt(). Scripts can ask too: `await apxConfirm({ message })`.
//
// The message's first question ("Move X to the trash?") becomes the title and
// the rest the body. The confirm button takes the clicked control's own text
// ("Delete forever"), or `data-confirm-label`. Destructive styling follows
// the control (danger/destructive classes) or `data-confirm-danger`.

export function confirmStore() {
    return {
        open: false,
        title: '',
        body: '',
        label: t('Confirm'),
        danger: false,
        expected: null,
        typed: '',
        resolve: null,
        opener: null,

        ask(opts) {
            this.resolve?.(false);
            Object.assign(this, { title: '', body: '', label: t('Confirm'), danger: false, expected: null }, opts, { typed: '', open: true });
            this.opener = document.activeElement;
            return new Promise((resolve) => { this.resolve = resolve });
        },

        get ready() {
            return this.expected === null || this.typed.trim().toLowerCase() === this.expected.toLowerCase();
        },

        answer(ok) {
            if (ok && ! this.ready) return;
            this.open = false;
            const resolve = this.resolve;
            this.resolve = null;
            resolve?.(ok);
            if (this.opener?.isConnected) this.opener.focus({ preventScroll: true });
        },
    };
}

/** Split "Question? More text.\n\nType delete to confirm." into a title and a body. */
export function splitMessage(message) {
    const text = (message || t('Are you sure?')).replace(/\s*Type \S+ to confirm\.?\s*$/i, '').trim();
    const q = text.indexOf('?');
    if (q > 0 && q < 140) return { title: text.slice(0, q + 1), body: text.slice(q + 1).trim() };
    return { title: t('Are you sure?'), body: text };
}

function labelFor(el) {
    if (el.dataset.confirmLabel) return el.dataset.confirmLabel;
    const text = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').replace(/\bDel\b$/, '').trim();
    return text && text.length <= 32 ? text : t('Confirm');
}

export function registerConfirm(Livewire, Alpine) {
    window.apxConfirm = (opts) => Alpine.store('confirm').ask({ ...splitMessage(opts.message), ...opts });

    // Runs after Livewire's own wire:confirm set-up (hooks run in the order they
    // were added), so this replaces the native dialog on every element.
    Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm') return;

        const prompt = directive.modifiers.includes('prompt');
        let message = directive.expression.replaceAll('\\n', '\n');
        let expected = null;
        if (prompt) [message, expected] = message.split('|');

        el.__livewire_confirm = (action) => {
            const danger = 'confirmDanger' in el.dataset || prompt || /danger|destructive/.test(el.className);
            Alpine.store('confirm')
                .ask({ ...splitMessage(message), label: labelFor(el), danger, expected: expected?.trim() || null })
                .then((ok) => ok && action());
        };
    });
}
