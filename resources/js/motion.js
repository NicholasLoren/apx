// GSAP motion, loaded after first paint and never under reduced motion.
// Reveals move elements only (no opacity), so content is readable at rest.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function startMotion(root) {
    ScrollTrigger.getAll().forEach((t) => t.kill());

    ScrollTrigger.batch(root.querySelectorAll('[data-reveal]'), {
        start: 'top 92%',
        once: true,
        onEnter: (els) => gsap.from(els, { y: 28, duration: 0.9, ease: 'expo.out', stagger: 0.07, clearProps: 'transform' }),
    });

    root.querySelectorAll('[data-count]').forEach((el) => {
        const target = Number(el.dataset.count);
        const obj = { v: 0 };
        gsap.to(obj, {
            v: target,
            duration: 1.4,
            ease: 'expo.out',
            scrollTrigger: { trigger: el, start: 'top 95%', once: true },
            onUpdate: () => { el.textContent = Math.round(obj.v).toLocaleString('en-US'); },
        });
    });
}
