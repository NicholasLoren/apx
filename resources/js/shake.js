// Shake invalid fields (D-05). Works for plain forms and Livewire:
// any control that gains aria-invalid="true" shakes once.
const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function shake(el) {
    if (!el || reduce()) return;
    el.classList.remove('apx-shake');
    void el.offsetWidth; // restart the animation
    el.classList.add('apx-shake');
    el.addEventListener('animationend', () => el.classList.remove('apx-shake'), { once: true });
}

let observer;
export function shakeInvalid(root) {
    root.querySelectorAll('[aria-invalid="true"]').forEach(shake);
    observer?.disconnect();
    observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            if (m.type === 'attributes' && m.target.getAttribute('aria-invalid') === 'true' && m.oldValue !== 'true') {
                shake(m.target);
            }
            if (m.type === 'childList') {
                m.addedNodes.forEach((n) => n.nodeType === 1 && n.querySelectorAll?.('[aria-invalid="true"]').forEach(shake));
            }
        }
    });
    observer.observe(root.body ?? root, { attributes: true, attributeFilter: ['aria-invalid'], attributeOldValue: true, subtree: true, childList: true });
}

// x-shake: shake the element whenever the expression becomes true.
export function registerShake(Alpine) {
    Alpine.directive('shake', (el, { expression }, { effect, evaluateLater }) => {
        const get = evaluateLater(expression);
        effect(() => get((v) => v && shake(el)));
    });
    Alpine.magic('shake', () => (el) => shake(el));
}
