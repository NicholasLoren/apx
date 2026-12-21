// Price ticker on the home page: drifts slowly sideways and loops for ever.
//
// The strip is a normal scroll box, so people can still scroll it with a
// trackpad, a touch swipe, the keyboard (arrows when focused) or by dragging
// with the mouse. The browser renders one copy of the prices; this script
// adds copies so there is always more on either side, and when the scroll
// position passes one full copy it moves back by exactly that width. The
// copies are identical, so the jump cannot be seen and there is no snap.
//
// Movement stops while the pointer is over the strip, while it has keyboard
// focus, for a moment after a touch or a scroll, when the strip is off
// screen or the tab is hidden, and always for people who ask for reduced
// motion (they can still scroll it round and round).

const SPEED = 28; // pixels per second
const RESUME_AFTER = 1800; // ms after a touch, drag or scroll

export function ticker() {
    // Plain state outside Alpine's reactivity: it changes every frame, and
    // reactive writes that often would wake other components on the page.
    const t = {
        pos: 0, // the scroll position as a fraction; scrollLeft alone rounds on some browsers
        set: 0, // width of one copy of the prices
        last: 0, // the scrollLeft this script wrote last
        frame: null,
        then: 0,
        hovered: false,
        focused: false,
        visible: true,
        heldUntil: 0,
        drag: null,
        reduce: window.matchMedia('(prefers-reduced-motion: reduce)'),
        box: null,
        track: null,
        original: [],

        start() {
            if (t.frame || t.reduce.matches || !t.visible || document.hidden || !t.set) return;
            t.then = performance.now();
            const step = (now) => {
                const dt = Math.min(now - t.then, 100); // no leap after a stalled frame
                t.then = now;
                if (!t.paused()) {
                    t.pos += (SPEED * dt) / 1000;
                    t.box.scrollLeft = t.pos;
                    t.last = t.box.scrollLeft;
                    t.wrap();
                }
                t.frame = requestAnimationFrame(step);
            };
            t.frame = requestAnimationFrame(step);
        },

        stop() {
            if (t.frame) cancelAnimationFrame(t.frame);
            t.frame = null;
        },

        // Copies enough sets to cover the box twice over, and starts one set
        // in, so there is room to scroll left as well as right.
        measure() {
            const first = t.original[0];
            t.track.querySelectorAll('[data-copy]').forEach((n) => n.remove());
            const copy = () => t.original.forEach((n) => {
                const c = n.cloneNode(true);
                c.setAttribute('data-copy', '');
                c.setAttribute('aria-hidden', 'true');
                c.inert = true;
                t.track.appendChild(c);
            });

            copy();
            const set = t.track.querySelector('[data-copy]').offsetLeft - first.offsetLeft;
            if (set <= 0) return;
            const sets = Math.ceil(t.box.clientWidth / set) + 2;
            for (let i = 1; i < sets; i++) copy();

            const offset = t.set ? ((t.pos % t.set) + t.set) % t.set : 0;
            t.set = set;
            t.jump(set + offset);
            t.start();
        },

        jump(to) {
            t.pos = to;
            t.box.scrollLeft = to;
            t.last = t.box.scrollLeft;
        },

        // Keeps the position within the second copy, so a full copy is always
        // ahead and behind. Works the same for the drift and for people.
        wrap() {
            if (!t.set) return;
            if (t.pos >= t.set * 2) t.jump(t.pos - t.set);
            else if (t.pos < t.set) t.jump(t.pos + t.set);
        },

        scrolled() {
            const now = t.box.scrollLeft;
            if (Math.abs(now - t.last) < 1) return; // our own step
            t.pos = now;
            t.last = now;
            t.hold();
            t.wrap();
        },

        hold() {
            t.heldUntil = performance.now() + RESUME_AFTER;
        },

        paused() {
            return t.hovered || t.focused || t.drag || performance.now() < t.heldUntil;
        },

        // Mouse drag to scroll; touch and pens scroll natively.
        press(e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            t.drag = { x: e.clientX, from: t.pos, moved: false };
        },

        move(e) {
            if (!t.drag) return;
            const dx = e.clientX - t.drag.x;
            if (!t.drag.moved && Math.abs(dx) < 4) return;
            if (!t.drag.moved) {
                t.drag.moved = true;
                t.box.setPointerCapture(e.pointerId);
                t.box.dataset.dragging = '';
            }
            t.jump(t.drag.from - dx);
            t.wrap();
            t.drag.from = t.pos + dx; // keep following the pointer across a wrap
        },

        endDrag() {
            if (!t.drag) return;
            delete t.box.dataset.dragging;
            t.drag = null;
            t.hold();
        },
    };

    let resizer, seen, onVisibility, onMotion;

    return {
        // The prices are in the page already; copying them and starting the drift waits
        // until the browser is idle, so it is not part of the page's loading work (T-04).
        init() {
            const idle = window.requestIdleCallback || ((fn) => setTimeout(fn, 300));
            idle(() => this.setup(), { timeout: 3000 });
        },

        setup() {
            if (!this.$refs.box?.isConnected) return; // navigated away before idle
            t.box = this.$refs.box;
            t.track = this.$refs.track;
            t.original = [...t.track.children];
            if (!t.original.length) return;
            const box = t.box;

            t.measure();
            resizer = new ResizeObserver(() => t.measure());
            resizer.observe(box);

            seen = new IntersectionObserver(([e]) => {
                t.visible = e.isIntersecting;
                t.visible ? t.start() : t.stop();
            });
            seen.observe(box);

            onVisibility = () => (document.hidden ? t.stop() : t.start());
            document.addEventListener('visibilitychange', onVisibility);
            onMotion = () => (t.reduce.matches ? t.stop() : t.start());
            t.reduce.addEventListener('change', onMotion);

            box.addEventListener('scroll', () => t.scrolled(), { passive: true });
            box.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') t.hovered = true; });
            box.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') { t.hovered = false; t.endDrag(); } });
            // Keyboard focus pauses it; a mouse click also focuses the box, and that should not.
            box.addEventListener('focusin', () => (t.focused = box.matches(':focus-visible')));
            box.addEventListener('focusout', () => (t.focused = false));
            box.addEventListener('pointerdown', (e) => t.press(e));
            box.addEventListener('pointermove', (e) => t.move(e));
            box.addEventListener('pointerup', () => t.endDrag());
            box.addEventListener('pointercancel', () => t.endDrag());
            box.addEventListener('touchstart', () => t.hold(), { passive: true });

            t.start();
        },

        destroy() {
            t.stop();
            resizer?.disconnect();
            seen?.disconnect();
            document.removeEventListener('visibilitychange', onVisibility);
            t.reduce.removeEventListener('change', onMotion);
        },

        // For tests and debugging.
        get tickerState() {
            return t;
        },
    };
}
