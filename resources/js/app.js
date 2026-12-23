// Livewire's ESM build ships Alpine, so Alpine is loaded exactly once.
// The layout uses @livewireScriptConfig instead of @livewireScripts.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import focus from '@alpinejs/focus';
import anchor from '@alpinejs/anchor';
import collapse from '@alpinejs/collapse';
import intersect from '@alpinejs/intersect';
import { keepThemeAcrossNavigation, themeToggle } from './theme';
import { cookieConsent } from './consent';
import { passwordField, emailSuggest } from './auth';
import dashboardShell from './dashboard';
import { dataTable, contextMenu } from './data-table';
import { shakeInvalid, registerShake } from './shake';
import { lazyImages } from './lazy';
import { imageUpload } from './image-editor';
import { numberInput } from './number-input';
import { phoneInput } from './phone-input';
import { confirmStore, registerConfirm } from './confirm';
import { markdownToolbar } from './markdown-toolbar';
import { ticker } from './ticker';

Alpine.plugin(focus);
Alpine.plugin(anchor);
Alpine.plugin(collapse);
Alpine.plugin(intersect);

Alpine.data('themeToggle', themeToggle);
keepThemeAcrossNavigation();
Alpine.data('cookieConsent', cookieConsent);
Alpine.data('passwordField', passwordField);
Alpine.data('emailSuggest', emailSuggest);
Alpine.data('dashboardShell', dashboardShell);
Alpine.data('dataTable', dataTable);
Alpine.data('contextMenu', contextMenu);
Alpine.data('imageUpload', imageUpload);
Alpine.data('numberInput', numberInput);
Alpine.data('phoneInput', phoneInput);
Alpine.data('apxMarkdownToolbar', markdownToolbar);
Alpine.data('apxTicker', ticker);
Alpine.store('confirm', confirmStore());
registerConfirm(Livewire, Alpine);

// <x-apx.district-map>: Leaflet and the tiles load only once maps are allowed (D-17)
// and the map scrolls near the viewport (D-05).
Alpine.data('districtMap', (points, label, allowedOnServer = false, options = {}) => ({
    allowed: false,
    near: false,
    state: 'idle', // idle | loading | ready | failed
    map: null,
    init() {
        // The banner that defines apxConsent may start after this component, so the server's reading counts too.
        this.allowed = allowedOnServer || Boolean(window.apxConsent?.allows('maps'));
        window.addEventListener('apx:consent', (e) => { this.allowed = Boolean(e.detail.maps); this.load(); });
    },
    allow() { window.dispatchEvent(new CustomEvent('apx-consent-grant', { detail: 'maps' })); },
    seen() { this.near = true; this.load(); },
    async load() {
        if (!this.allowed || !this.near || this.state === 'loading' || this.state === 'ready') return;
        this.state = 'loading';
        try {
            const { createDistrictMap } = await import('./district-map');
            this.map = createDistrictMap(this.$refs.stage, points, { label, ...options });
            this.state = 'ready';
        } catch {
            this.map?.dispose();
            this.map = null;
            this.state = 'failed';
        }
    },
    destroy() { this.map?.dispose(); },
}));

// <x-ui.model-viewer>: an uploaded .glb, fetched with three.js only when asked for.
Alpine.data('modelViewer', (src, label) => ({
    state: 'idle', // idle | loading | ready | failed
    viewer: null,
    async load() {
        if (this.state === 'loading' || this.state === 'ready') return;
        this.state = 'loading';
        try {
            const { createSpecimenViewer } = await import('./specimen-3d');
            this.viewer = createSpecimenViewer(this.$refs.stage, { src, label });
            this.viewer.start();
            await this.viewer.loaded;
            this.state = 'ready';
        } catch {
            this.viewer?.dispose();
            this.viewer = null;
            this.state = 'failed';
        }
    },
    destroy() {
        this.viewer?.dispose();
    },
}));

// <x-apx.specimen-viewer>: three.js is a separate chunk, fetched only on "3D".
Alpine.data('specimenViewer', () => ({
    mode: 'photo',
    state: 'idle', // idle | loading | ready | failed
    viewer: null,
    async show3d() {
        this.mode = '3d';
        if (this.viewer) { this.viewer.start(); return; }
        this.state = 'loading';
        try {
            const { createSpecimenViewer } = await import('./specimen-3d');
            this.viewer = createSpecimenViewer(this.$refs.stage);
            this.state = 'ready';
            if (this.mode === '3d') this.viewer.start();
        } catch (e) {
            this.state = 'failed';
            this.mode = 'photo';
        }
    },
    showPhoto() {
        this.mode = 'photo';
        this.viewer?.stop();
    },
    destroy() {
        this.viewer?.dispose();
    },
}));

registerShake(Alpine);

Livewire.start();

// Work that must never block first paint.
const boot = () => {
    lazyImages(document);
    shakeInvalid(document);

    const idle = window.requestIdleCallback || ((fn) => setTimeout(fn, 200));
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce && document.querySelector('[data-reveal], [data-count]')) {
        idle(() => import('./motion').then(({ startMotion }) => startMotion(document)));
    }
};

document.addEventListener('livewire:navigated', boot);
