// Images below the fold use native loading="lazy". Images inside
// horizontal scrollers use data-src and load when they scroll into view.
let io;
export function lazyImages(root) {
    const done = (img) => img.classList.add('is-loaded');
    root.querySelectorAll('img.apx-lazy').forEach((img) => {
        if (img.complete && img.naturalWidth) done(img);
        else img.addEventListener('load', () => done(img), { once: true });
    });

    io?.disconnect();
    io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (!e.isIntersecting) return;
            const img = e.target;
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
            io.unobserve(img);
        });
    }, { rootMargin: '200px' });
    root.querySelectorAll('img[data-src]').forEach((img) => io.observe(img));
}
