// Dashboard lists (T-15) as in prototype v2: remembered layout, saved views,
// row keys, shift-click ranges and the right-click menu.

const typing = (el) => el?.closest?.('input, textarea, select, [contenteditable="true"]');

// Query string of a list without paging or an open record, to compare views.
const DROP = ['page', 'c', 'user', 'entry', 'invite', 'inv', 'item', 'l', 'view'];
const norm = (search) => {
    const p = new URLSearchParams(search);
    DROP.forEach((k) => p.delete(k));
    p.sort();
    return p.toString();
};

const toast = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: { message } }));

/** <x-ui.data-table>: Alpine state for one list. */
export function dataTable(id, hidden, labels = {}) {
    return {
        key: `apx-dt-${id}`,
        showF: true,
        sheet: false,
        wide: matchMedia('(min-width: 768px)').matches,
        dense: false,
        hidden,
        widths: {},
        sizing: null,
        labels,
        order: [],
        dragging: null,
        saved: [],
        here: norm(location.search),
        naming: false,
        viewName: '',
        lastCk: null,

        init() {
            try {
                const p = JSON.parse(localStorage.getItem(this.key)) ?? {};
                ['showF', 'dense', 'hidden', 'widths', 'order'].forEach((k) => k in p && (this[k] = p[k]));
                this.saved = JSON.parse(localStorage.getItem(`${this.key}-views`)) ?? [];
            } catch {}
            matchMedia('(min-width: 768px)').addEventListener('change', (e) => (this.wide = e.matches));
            ['showF', 'dense', 'hidden'].forEach((k) => this.$watch(k, () => this.save()));
            // Column order is applied in the browser: put the cells back in the server's
            // order before Livewire compares the page, and in this device's order after.
            const mine = (component) => {
                try {
                    return component.id === this.$wire.$id;
                } catch {
                    return false;
                }
            };
            window.Livewire?.hook('morph', ({ component }) => mine(component) && this.arrange([]));
            window.Livewire?.hook('morphed', ({ component }) => mine(component) && this.arrange(this.colOrder));
            this.arrange(this.colOrder);

            // Livewire rewrites the URL after each update; keep the active saved view in step.
            window.Livewire?.hook('commit', ({ component, succeed }) => {
                if (component.id === this.$wire.$id) succeed(() => setTimeout(() => (this.here = norm(location.search))));
            });
        },
        save() {
            try {
                localStorage.setItem(
                    this.key,
                    JSON.stringify({ showF: this.showF, dense: this.dense, hidden: this.hidden, widths: this.widths, order: this.order }),
                );
            } catch {}
        },

        get filtersOpen() {
            return this.wide ? this.showF : this.sheet;
        },
        toggleFilters() {
            this.wide ? (this.showF = !this.showF) : (this.sheet = !this.sheet);
        },
        openFilters() {
            this.wide ? (this.showF = true) : (this.sheet = true);
            this.$nextTick(() => document.getElementById(`${id}-filters`)?.querySelector('summary, input')?.focus());
        },
        toggleCol(c) {
            this.hidden = this.hidden.includes(c) ? this.hidden.filter((x) => x !== c) : [...this.hidden, c];
        },
        hideCol(c, label) {
            if (!this.hidden.includes(c)) this.hidden = [...this.hidden, c];
            toast(`${label} hidden. Show it again from Columns.`);
        },

        // Column widths: drag the edge of a heading, double-click it to reset; the heading
        // menu can also widen, narrow and reset. Remembered per list on this device.
        // One rule per resized column, on screens wide enough for a table.
        get widthCss() {
            const at = `[data-dt="${id}"]`;
            return Object.entries(this.widths)
                .filter(([c, w]) => /^[\w-]+$/.test(c) && Number.isFinite(w))
                .map(([c, w]) => `@media (min-width: 640px) { ${at} :is(th, td)[data-col="${c}"] { width: ${w}px; min-width: ${w}px; max-width: ${w}px; overflow: hidden; text-overflow: ellipsis } }`)
                .join('\n');
        },
        startSize(e, c) {
            if (e.button !== 0) return;
            e.preventDefault();
            const th = e.target.closest('th');
            const x0 = e.clientX;
            const w0 = th.getBoundingClientRect().width;
            this.sizing = c;
            e.target.setPointerCapture(e.pointerId);
            const move = (ev) => (this.widths = { ...this.widths, [c]: Math.round(Math.max(70, Math.min(640, w0 + ev.clientX - x0))) });
            const end = () => {
                e.target.removeEventListener('pointermove', move);
                this.sizing = null;
                this.save();
            };
            e.target.addEventListener('pointermove', move);
            e.target.addEventListener('pointerup', end, { once: true });
            e.target.addEventListener('pointercancel', end, { once: true });
        },
        nudgeCol(c, by, el) {
            const now = this.widths[c] ?? el.closest('th').getBoundingClientRect().width;
            this.widths = { ...this.widths, [c]: Math.round(Math.max(70, Math.min(640, now + by))) };
            this.save();
        },
        resetCol(c) {
            const { [c]: _, ...rest } = this.widths;
            this.widths = rest;
            this.save();
        },

        // Column order: arrows, Alt ↑ ↓ or drag in the Columns menu. The first column,
        // the checkboxes and the row menu stay where they are.
        get colOrder() {
            const keys = Object.keys(this.labels);
            const mine = this.order.filter((k) => keys.includes(k));
            return [...mine, ...keys.filter((k) => !mine.includes(k))];
        },
        arrange(order) {
            // Found by id: called from inside the Columns menu, $root would be the menu.
            const table = document.querySelector(`[data-dt="${id}"] table`);
            if (!table) return;
            const server = [...table.querySelectorAll('thead th[data-col]')].map((th) => th.dataset.col);
            const rank = (c) => (order.includes(c) ? order.indexOf(c) : 1000 + server.indexOf(c));
            table.querySelectorAll('tr').forEach((tr) => {
                const cells = [...tr.children].filter((td) => td.dataset.col);
                const want = [...cells].sort((a, b) => rank(a.dataset.col) - rank(b.dataset.col));
                if (want.every((c, i) => c === cells[i])) return;
                const marks = cells.map((c) => {
                    const m = document.createComment('');
                    c.before(m);
                    return m;
                });
                want.forEach((c, i) => marks[i].replaceWith(c));
            });
        },
        setOrder(o) {
            this.order = o;
            this.save();
            this.arrange([]);
            this.arrange(o);
        },
        moveCol(c, by) {
            const o = this.colOrder;
            const i = o.indexOf(c);
            const j = i + by;
            if (i < 0 || j < 0 || j >= o.length) return;
            [o[i], o[j]] = [o[j], o[i]];
            this.setOrder(o);
        },
        dropCol(c) {
            const from = this.dragging;
            this.dragging = null;
            if (!from || from === c) return;
            const o = this.colOrder;
            const down = o.indexOf(from) < o.indexOf(c);
            o.splice(o.indexOf(from), 1);
            o.splice(o.indexOf(c) + (down ? 1 : 0), 0, from);
            this.setOrder(o);
        },
        resetLayout(hidden) {
            this.hidden = hidden;
            this.widths = {};
            this.setOrder([]);
        },

        // Saved views: the search and filters of this list, kept on this device as a tab.
        isView(v) {
            return this.here === v.qs;
        },
        saveView() {
            const l = this.viewName.trim();
            if (!l) return this.$refs.viewName?.focus();
            this.saved = [...this.saved.filter((v) => v.l !== l), { l, qs: norm(location.search) }];
            this.storeViews();
            [this.naming, this.viewName] = [false, ''];
            toast(`View “${l}” saved`);
        },
        openView(v) {
            const url = location.pathname + (v.qs ? `?${v.qs}` : '');
            window.Livewire?.navigate ? window.Livewire.navigate(url) : (location.href = url);
        },
        deleteView(v) {
            this.saved = this.saved.filter((x) => x !== v);
            this.storeViews();
            toast(`View “${v.l}” deleted`);
        },
        storeViews() {
            try {
                localStorage.setItem(`${this.key}-views`, JSON.stringify(this.saved));
            } catch {}
        },

        // Rows: ↑ ↓ or J K move, Space or X selects, Enter quick view, O open, E edit,
        // Del delete, the menu key or Shift F10 opens the row's menu. Keys run the
        // row menu item that carries the same data-key, so permissions stay server-side.
        rowKey(e) {
            const tr = e.target;
            if (!tr.matches?.('tr[data-row]') || e.ctrlKey || e.metaKey || e.altKey) return;
            const k = e.key;
            const move = (to) => {
                e.preventDefault();
                to?.matches('tr[data-row]') && to.focus();
            };
            if (k === 'ArrowDown' || k === 'j') return move(tr.nextElementSibling);
            if (k === 'ArrowUp' || k === 'k') return move(tr.previousElementSibling);
            if (k === ' ' || k === 'x') {
                e.preventDefault();
                return tr.querySelector('input[data-ck]')?.click();
            }
            if (k === 'ContextMenu' || (e.shiftKey && k === 'F10')) {
                e.preventDefault();
                const r = tr.getBoundingClientRect();
                return tr.dispatchEvent(new CustomEvent('apx-context', { bubbles: true, detail: { x: r.left + 60, y: r.bottom } }));
            }
            const want = { Enter: 'Enter', o: 'O', e: 'E', Delete: 'Del', Backspace: 'Del' }[k];
            const item = want && tr.querySelector(`[data-ctx-menu] [data-key="${want}"]:not([disabled])`);
            if (item) {
                e.preventDefault();
                item.click();
            }
        },
        rowOpen(e) {
            const tr = e.target.closest('tr[data-row]');
            if (tr && !e.target.closest('a, button, input, label')) tr.querySelector('[data-ctx-menu] [data-key="Enter"]')?.click();
        },

        // Shift-click a row checkbox to select or clear every row in between.
        rowCheck(e) {
            const box = e.target;
            if (!box.matches?.('input[data-ck]')) return;
            const ids = [...this.$root.querySelectorAll('input[data-ck]')].map((b) => b.value);
            if (e.shiftKey && this.lastCk !== null && ids.includes(this.lastCk) && this.lastCk !== box.value) {
                const on = box.checked;
                e.preventDefault();
                const [a, b] = [ids.indexOf(this.lastCk), ids.indexOf(box.value)].sort((x, y) => x - y);
                const sel = new Set(this.$wire.selected.map(Number));
                ids.slice(a, b + 1).forEach((i) => (on ? sel.add(Number(i)) : sel.delete(Number(i))));
                this.$wire.set('selected', [...sel]);
            }
            this.lastCk = box.value;
        },
    };
}

/**
 * <x-ui.context-menu>: right-click (or long-press, or the menu key) shows the
 * actions of what is under the pointer: a row's menu, a list's page menu, or
 * general page actions. Items stand in for the real menu buttons and click them,
 * so Livewire actions, confirmations and permissions are the ones on the page.
 * Shift + right-click keeps the browser's own menu.
 */
export function contextMenu() {
    // The real menu items behind the shown ones, and where focus was. Kept here, not
    // on this.$el: in Alpine, $el is whichever element ran the handler (the clicked
    // item in run()), so anything stored on it would be lost between open and click.
    let source = [];
    let returnTo = null;

    return {
        open: false,
        x: 0,
        y: 0,
        title: '',
        items: [],
        press: null,

        onContext(e) {
            if (e.shiftKey || typing(e.target) || !e.target.closest?.('[data-dash-content]')) return;
            e.preventDefault();
            this.show(e.target, e.clientX, e.clientY);
        },
        onPress(e) {
            clearTimeout(this.press);
            if (!e.target.closest?.('[data-dash-content]') || e.target.closest('input, textarea, select, a, button')) return;
            const t = e.touches[0];
            this.press = setTimeout(() => {
                navigator.vibrate?.(10);
                this.show(e.target, t.clientX, t.clientY);
            }, 550);
        },

        show(target, x, y) {
            const src = target.closest('[data-ctx]');
            const host = src && (src.dataset.ctxFor ? document.getElementById(src.dataset.ctxFor) : src);
            const menu = host && (host.matches('[data-ctx-menu]') ? host : host.querySelector('[data-ctx-menu]'));
            let els = menu ? [...menu.querySelectorAll(':scope > [role=menuitem], :scope > [role=menuitemcheckbox], :scope > hr')] : [];
            let title = src?.dataset.ctx ?? '';
            if (!els.some((el) => el.tagName !== 'HR')) {
                els = [...this.$refs.general.children];
                title = document.querySelector('[data-dash-content] h1')?.textContent.trim() ?? '';
            }
            // Drop separators at either end or next to each other.
            els = els.filter((el, i, all) => el.tagName !== 'HR' || (i > 0 && i < all.length - 1 && all[i - 1].tagName !== 'HR'));

            source = els;
            returnTo = document.activeElement;
            this.items = els.map((el, i) =>
                el.tagName === 'HR'
                    ? { i, sep: true }
                    : {
                          i,
                          label: (el.querySelector('[data-label]') ?? el).textContent.trim().replace(/\s+/g, ' '),
                          icon: el.querySelector('svg')?.outerHTML ?? '',
                          key: el.dataset.key ?? '',
                          danger: el.hasAttribute('data-danger'),
                          disabled: el.disabled || el.getAttribute('aria-disabled') === 'true',
                      },
            );
            [this.title, this.x, this.y, this.open] = [title, x, y, true];
            this.$nextTick(() => {
                const r = this.$refs.panel.getBoundingClientRect();
                this.x = Math.max(8, Math.min(x, innerWidth - r.width - 8));
                this.y = Math.max(8, y + r.height > innerHeight - 8 ? y - r.height : y);
                this.$refs.panel.querySelector('button:not([disabled])')?.focus();
            });
        },
        run(i) {
            const el = source[i];
            this.close(false);
            el?.click();
        },
        close(refocus = true) {
            if (!this.open) return;
            this.open = false;
            if (refocus) returnTo?.focus?.();
        },
        move(d) {
            const bs = [...this.$refs.panel.querySelectorAll('button:not([disabled])')];
            const n = bs.indexOf(document.activeElement);
            bs[(n + d + bs.length) % bs.length]?.focus();
        },
    };
}
