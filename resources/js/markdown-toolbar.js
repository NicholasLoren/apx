// Formatting toolbar for the CMS text box (FR-122). Edits the textarea's own
// text and fires `input`, so wire:model picks the change up. No request is
// made until the person saves or previews.
export function markdownToolbar() {
    return {
        apply(how, mark) {
            const el = this.$refs.body;
            if (!el || el.disabled) return;
            const { selectionStart: start, selectionEnd: end, value } = el;
            const picked = value.slice(start, end);
            let insert, caretFrom, caretTo;

            if (how === 'wrap') {
                const text = picked || 'text';
                insert = mark + text + mark;
                caretFrom = start + mark.length;
                caretTo = caretFrom + text.length;
            } else if (how === 'line') {
                // Prefix each selected line (or the current line) with the mark.
                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const block = value.slice(lineStart, end);
                const lines = block.split('\n').map((l, i) => (mark === '1. ' ? `${i + 1}. ` : mark) + l.replace(/^(#{1,6} |- |\d+\. )/, ''));
                insert = lines.join('\n');
                el.setRangeText(insert, lineStart, end, 'end');
                this.changed(el);
                return;
            } else if (how === 'link') {
                const text = picked || 'link text';
                insert = `[${text}](/address)`;
                caretFrom = start + text.length + 3;
                caretTo = caretFrom + '/address'.length;
            } else if (how === 'table') {
                const lead = start > 0 && value[start - 1] !== '\n' ? '\n\n' : '';
                insert = `${lead}| Heading | Heading |\n|---|---|\n| Cell | Cell |\n`;
                caretFrom = caretTo = start + insert.length;
            } else if (how === 'cards') {
                // A {cards} block: each item is ":icon: **Title**: text".
                const lead = start > 0 && value[start - 1] !== '\n' ? '\n\n' : '';
                insert = `${lead}{cards}\n\n- :check: **Title**: Text\n- :check: **Title**: Text\n`;
                caretFrom = start + lead.length + '{cards}\n\n- :check: **'.length;
                caretTo = caretFrom + 'Title'.length;
            } else {
                return;
            }

            el.setRangeText(insert, start, end, 'end');
            el.setSelectionRange(caretFrom, caretTo);
            this.changed(el);
        },

        changed(el) {
            el.focus();
            el.dispatchEvent(new Event('input', { bubbles: true }));
        },
    };
}
