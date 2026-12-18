// Atlas map (FR-23): one marker per district at its approximate centre, sized by
// how many minerals are recorded there. Loaded only after the visitor allows maps
// (D-17), because the map images come from OpenStreetMap's tile servers.
// Not cadastral: a marker marks a district, not a deposit.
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

export function createDistrictMap(stage, points, { label }) {
    const css = getComputedStyle(stage);
    const colour = css.getPropertyValue('--color-primary').trim() || '#337ab7';
    const ring = css.getPropertyValue('--color-card').trim() || '#fff';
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
        return marker;
    });

    const chosen = points.filter((p) => p.selected);
    const focus = chosen.length ? chosen : points;
    if (focus.length > 1) map.fitBounds(L.latLngBounds(focus.map((p) => [p.lat, p.lng])).pad(0.08), { maxZoom: 9 });
    else if (focus.length === 1) map.setView([focus[0].lat, focus[0].lng], 9);
    else map.fitBounds(UGANDA);

    if (chosen.length === 1) markers[points.indexOf(chosen[0])].openPopup();

    return { dispose: () => map.remove() };
}
