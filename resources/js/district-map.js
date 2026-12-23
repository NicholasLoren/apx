// Atlas map (FR-23): one marker per district at its approximate centre, sized by
// how many minerals are recorded there. Loaded only after the visitor allows maps
// (D-17), because the map images come from OpenStreetMap's tile servers.
// Not cadastral: a marker marks a district, not a deposit.
// FR-24: cited geology points sit on their own layers, occurrences as triangles and
// deposits as squares (shape as well as colour), and optional map-server (WMS) layers
// for geology and licence areas. Licensed areas otherwise point to the official cadastre.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const UGANDA = [[-1.55, 29.5], [4.3, 35.05]];

function el(tag, attrs = {}, text = '') {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
    if (text) node.textContent = text;
    return node;
}

// Built from DOM nodes, never HTML strings: names come from the database.
function popup(point) {
    const box = el('div', { class: 'apx-map-popup' });
    box.append(el('a', { href: point.url, class: 'apx-map-popup-title' }, `${point.name} district`));
    if (point.minerals.length) {
        const list = el('ul');
        point.minerals.forEach((m) => {
            const li = el('li');
            li.append(el('a', { href: m.url }, m.name));
            list.append(li);
        });
        box.append(list);
    }
    return box;
}

function featurePopup(f, text) {
    const box = el('div', { class: 'apx-map-popup' });
    box.append(f.url ? el('a', { href: f.url, class: 'apx-map-popup-title' }, f.name) : el('b', { class: 'apx-map-popup-title' }, f.name));
    const list = el('dl');
    [[text.commodity, f.commodity], [text.district, f.district], [text.type, f.kind], [text.grade, f.grade], [text.resource, f.resource]]
        .filter(([, v]) => v).forEach(([k, v]) => { list.append(el('dt', {}, k)); list.append(el('dd', {}, v)); });
    box.append(list);
    box.append(el('p', { class: 'apx-map-popup-source' }, `${text.source}: ${f.source}`));
    return box;
}

// Shapes drawn as small SVG icons, so they differ by outline as well as colour.
function shapeIcon(layer, fill, ring) {
    const shape = layer === 'deposit'
        ? `<rect x="3" y="3" width="14" height="14" fill="${fill}" stroke="${ring}" stroke-width="2"/>`
        : `<path d="M10 2 18 17H2Z" fill="${fill}" stroke="${ring}" stroke-width="2" stroke-linejoin="round"/>`;
    return L.divIcon({ className: 'apx-map-shape', html: `<svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true">${shape}</svg>`, iconSize: [20, 20], iconAnchor: [10, 10] });
}

function cadastreControl(cadastre, label) {
    const control = L.control({ position: 'bottomleft' });
    control.onAdd = () => {
        const box = el('div', { class: 'apx-map-cadastre' });
        const link = el('a', { href: cadastre.url, target: '_blank', rel: 'noopener', title: label }, `${label} ↗`);
        box.append(link);
        L.DomEvent.disableClickPropagation(box);
        return box;
    };
    return control;
}

export function createDistrictMap(stage, points, { label, features = [], overlays = [], cadastre = null, text = {} }) {
    // Theme tokens are light-dark() pairs, which canvas cannot paint: let the browser resolve them to rgb.
    const probe = el('span', { hidden: '' });
    stage.append(probe);
    const resolve = (token, fallback) => {
        probe.style.color = `var(${token}, ${fallback})`;
        return getComputedStyle(probe).color || fallback;
    };
    const colour = resolve('--color-primary', '#337ab7');
    const ring = resolve('--color-card', '#fff');
    const accent = resolve('--color-claim', '#a15c07');
    probe.remove();
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const map = L.map(stage, {
        scrollWheelZoom: false, // the page scrolls past the map; zoom with the buttons or pinch
        zoomSnap: 0.25,
        minZoom: 6,
        maxZoom: 12,
        maxBounds: L.latLngBounds(UGANDA).pad(0.6),
        fadeAnimation: !reduced,
        zoomAnimation: !reduced,
        // Canvas with a wide tolerance gives each marker a finger-sized tap area (NFR-01).
        renderer: L.canvas({ tolerance: 14 }),
    });
    map.getContainer().setAttribute('aria-label', label);
    map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const districts = L.layerGroup().addTo(map);
    const markers = points.map((p) => {
        const marker = L.circleMarker([p.lat, p.lng], {
            radius: Math.min(6 + p.minerals.length * 2, 14),
            color: ring,
            weight: 2,
            fillColor: colour,
            fillOpacity: p.selected === false ? 0.35 : 0.9,
        }).addTo(map);
        marker.bindTooltip(`${p.name}: ${p.minerals.map((m) => m.name).join(', ') || 'district'}`, { direction: 'top', offset: [0, -6] });
        marker.bindPopup(() => popup(p));
        districts.addLayer(marker);
        return marker;
    });

    const layers = { [text.districts ?? 'Districts']: districts };
    ['occurrence', 'deposit'].forEach((layer) => {
        const own = features.filter((f) => f.layer === layer);
        if (!own.length) return;
        const group = L.layerGroup(own.map((f) => L.marker([f.lat, f.lng], { icon: shapeIcon(layer, layer === 'deposit' ? colour : accent, ring), title: f.name, alt: f.name })
            .bindPopup(() => featurePopup(f, text)))).addTo(map);
        layers[layer === 'deposit' ? (text.deposits ?? 'Deposits') : (text.occurrences ?? 'Occurrences')] = group;
    });
    overlays.forEach((o) => {
        layers[o.name] = L.tileLayer.wms(o.url, { layers: o.layers, format: 'image/png', transparent: true, attribution: o.attribution || '', opacity: 0.7 });
    });
    if (Object.keys(layers).length > 1) L.control.layers(null, layers, { collapsed: matchMedia('(max-width: 640px)').matches }).addTo(map);
    if (cadastre?.url) cadastreControl(cadastre, text.cadastre ?? 'Licensed areas: official cadastre').addTo(map);

    const chosen = points.filter((p) => p.selected);
    const focus = chosen.length ? chosen : [...points, ...features];
    if (focus.length > 1) map.fitBounds(L.latLngBounds(focus.map((p) => [p.lat, p.lng])).pad(0.08), { maxZoom: 9 });
    else if (focus.length === 1) map.setView([focus[0].lat, focus[0].lng], 9);
    else map.fitBounds(UGANDA);

    if (chosen.length === 1) markers[points.indexOf(chosen[0])].openPopup();

    return { dispose: () => map.remove() };
}
