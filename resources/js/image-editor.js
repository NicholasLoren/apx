import { t } from './text';
// <x-ui.image-upload>: pick or drop photos, then crop, rotate, flip, zoom, adjust and
// resize each one before it is uploaded. Cropper.js and its CSS load on first use.
// The browser sends WebP where it can; the server converts every photo to an
// optimised WebP anyway (App\Support\WebpImage).

let lib = null;
const loadCropper = () =>
    (lib ??= Promise.all([import('cropperjs'), import('cropperjs/dist/cropper.css')]).then(([m]) => m.default));

const ASPECTS = { free: NaN, '4:3': 4 / 3, '3:2': 3 / 2, '16:9': 16 / 9, '1:1': 1 };

// Brightness, contrast and saturation in percent (100 = unchanged), on the pixels,
// so the result is the same in every browser.
function adjust(canvas, { b, c, s }) {
    if (b === 100 && c === 100 && s === 100) return canvas;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const d = img.data;
    const br = b / 100;
    const ct = c / 100;
    const sa = s / 100;
    for (let i = 0; i < d.length; i += 4) {
        let r = d[i] * br;
        let g = d[i + 1] * br;
        let bl = d[i + 2] * br;
        r = (r - 128) * ct + 128;
        g = (g - 128) * ct + 128;
        bl = (bl - 128) * ct + 128;
        const grey = 0.2126 * r + 0.7152 * g + 0.0722 * bl;
        d[i] = grey + (r - grey) * sa;
        d[i + 1] = grey + (g - grey) * sa;
        d[i + 2] = grey + (bl - grey) * sa;
    }
    ctx.putImageData(img, 0, 0);
    return canvas;
}

const toBlob = (canvas, type, q) => new Promise((done) => canvas.toBlob(done, type, q));

export function imageUpload({ model = null, multiple = true, max = 2400, min = [0, 0], quality = 0.9, aspect: fixed = null, linkUrl = null, csrf = null } = {}) {
    // Kept outside Alpine's reactive state: Cropper and File objects must not be proxied.
    let cropper = null;
    let queue = [];
    let done = [];
    let url = null;
    let wire = null;

    return {
        open: false,
        loading: false,
        idx: 0,
        total: 0,
        name: '',
        aspect: fixed ?? 'free',
        fixed,
        b: 100,
        c: 100,
        s: 100,
        size: max,
        sizes: [...new Set([max, 1600, 1200])].filter((n) => n <= max),
        natural: [0, 0],
        crop: [0, 0],
        uploading: false,
        progress: 0,
        error: '',
        results: [],
        dragOver: false,
        linkOpen: false,
        link: '',
        fetching: false,

        init() {
            // The editor is teleported to <body>: take $wire from where the component sits.
            wire = this.$wire;
            this.$watch('b', () => this.preview());
            this.$watch('c', () => this.preview());
            this.$watch('s', () => this.preview());
        },

        get out() {
            const [w, h] = this.crop;
            const k = Math.min(1, this.size / Math.max(w, h, 1));
            return [Math.round(w * k), Math.round(h * k)];
        },
        get tooSmall() {
            const [w, h] = this.out;
            return w < min[0] || h < min[1];
        },
        get edited() {
            return this.b !== 100 || this.c !== 100 || this.s !== 100;
        },

        pick(e) {
            this.start([...(e.target.files ?? [])]);
            e.target.value = '';
        },
        drop(e) {
            this.dragOver = false;
            this.start([...(e.dataTransfer?.files ?? [])]);
        },
        // "From a link": the server fetches the photo (a browser cannot read another
        // site's pixels), then it opens in the editor like a picked file.
        async fromLink() {
            const address = this.link.trim();
            if (!address || !linkUrl || this.fetching) return;
            this.fetching = true;
            this.error = '';
            try {
                const body = new FormData();
                body.append('url', address);
                const res = await fetch(linkUrl, {
                    method: 'POST',
                    body,
                    headers: { 'X-CSRF-TOKEN': csrf, Accept: 'image/*, text/plain' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    this.error =
                        res.status === 422 ? await res.text() : res.status === 429 ? t('Too many links at once. Wait a minute and try again.') : t('The photo could not be fetched. Try again, or download it and upload it.');
                    return;
                }
                const blob = await res.blob();
                const name = decodeURIComponent(res.headers.get('X-File-Name') || 'photo');
                this.link = '';
                this.linkOpen = false;
                this.start([new File([blob], name, { type: blob.type })]);
            } catch {
                this.error = t('The photo could not be fetched. Check your connection and try again.');
            } finally {
                this.fetching = false;
            }
        },
        start(files) {
            files = files.filter((f) => /^image\/(jpeg|png|webp)$/.test(f.type));
            if (!files.length) return (this.error = 'Choose JPEG, PNG or WebP photos.');
            queue = multiple ? files : files.slice(0, 1);
            done = [];
            this.error = '';
            [this.idx, this.total, this.open] = [0, queue.length, true];
            this.load();
        },

        async load() {
            const file = queue[this.idx];
            this.name = file.name;
            this.loading = true;
            Object.assign(this, { aspect: fixed ?? 'free', b: 100, c: 100, s: 100, size: this.sizes[0] });
            const Cropper = await loadCropper();
            cropper?.destroy();
            if (url) URL.revokeObjectURL(url);
            url = URL.createObjectURL(file);
            const img = this.$refs.img;
            img.src = url;
            await img.decode().catch(() => {});
            cropper = new Cropper(img, {
                viewMode: 1,
                autoCropArea: 1,
                aspectRatio: fixed ? ASPECTS[fixed] : NaN,
                background: false,
                guides: true,
                toggleDragModeOnDblclick: true,
                ready: () => {
                    const d = cropper.getImageData();
                    this.natural = [d.naturalWidth, d.naturalHeight];
                    this.loading = false;
                    this.preview();
                    this.$nextTick(() => this.$refs.apply?.focus());
                },
                crop: (e) => (this.crop = [Math.round(e.detail.width), Math.round(e.detail.height)]),
            });
        },

        // Show the adjustments on the photo while editing.
        preview() {
            const f = `brightness(${this.b}%) contrast(${this.c}%) saturate(${this.s}%)`;
            this.$refs.img?.parentElement?.querySelectorAll('.cropper-container img').forEach((i) => (i.style.filter = f));
        },
        setAspect(k) {
            this.aspect = k;
            cropper?.setAspectRatio(ASPECTS[k]);
        },
        rotate(deg) {
            cropper?.rotate(deg);
        },
        flip(axis) {
            if (!cropper) return;
            const d = cropper.getData();
            axis === 'x' ? cropper.scaleX(-(d.scaleX || 1)) : cropper.scaleY(-(d.scaleY || 1));
        },
        zoom(by) {
            cropper?.zoom(by);
        },
        reset() {
            cropper?.reset();
            this.setAspect('free');
            Object.assign(this, { b: 100, c: 100, s: 100 });
        },
        // Arrow keys move the crop (Shift: faster), + and - zoom, R rotates.
        key(e) {
            if (!cropper || e.target.closest('input, select, button')) return;
            const step = e.shiftKey ? 10 : 1;
            const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
            if (moves[e.key]) {
                e.preventDefault();
                const d = cropper.getCropBoxData();
                cropper.setCropBoxData({ left: d.left + moves[e.key][0], top: d.top + moves[e.key][1] });
            } else if (e.key === '+' || e.key === '=') this.zoom(0.1);
            else if (e.key === '-') this.zoom(-0.1);
            else if (e.key === 'r' || e.key === 'R') this.rotate(e.shiftKey ? -90 : 90);
        },

        async apply() {
            if (!cropper || this.tooSmall) return;
            this.loading = true;
            const canvas = adjust(
                cropper.getCroppedCanvas({ maxWidth: this.size, maxHeight: this.size, imageSmoothingEnabled: true, imageSmoothingQuality: 'high' }),
                this,
            );
            let blob = await toBlob(canvas, 'image/webp', quality);
            if (!blob || blob.type !== 'image/webp') blob = await toBlob(canvas, 'image/jpeg', 0.92);
            const base = this.name.replace(/\.[^.]+$/, '') || 'photo';
            done.push(new File([blob], `${base}.${blob.type === 'image/webp' ? 'webp' : 'jpg'}`, { type: blob.type }));
            this.next();
        },
        skip() {
            this.next();
        },
        next() {
            if (++this.idx < queue.length) return this.load();
            this.close();
            this.send();
        },
        cancel() {
            done = [];
            this.close();
        },
        close() {
            this.open = false;
            this.loading = false;
            cropper?.destroy();
            cropper = null;
            if (url) URL.revokeObjectURL(url);
            url = null;
            queue = [];
        },

        // Upload what was edited to the Livewire property, or (with no model, as on
        // the styleguide) only show the results.
        send() {
            const files = done;
            done = [];
            if (!files.length) return;
            if (!model) {
                this.results = [
                    ...this.results,
                    ...files.map((f) => ({ name: f.name, kb: Math.round(f.size / 1024), src: URL.createObjectURL(f) })),
                ];
                return;
            }
            this.uploading = true;
            this.progress = 0;
            const finish = () => (this.uploading = false);
            const fail = () => {
                this.uploading = false;
                this.error = t('The upload failed. Check your connection and try again.');
            };
            const progress = (e) => (this.progress = e.detail.progress);
            multiple
                ? wire.uploadMultiple(model, files, finish, fail, progress)
                : wire.upload(model, files[0], finish, fail, progress);
        },
    };
}
