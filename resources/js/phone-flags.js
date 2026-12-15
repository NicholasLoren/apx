// Flag pictures for the phone input: ISO code -> URL of an SVG (flag-icons, MIT).
// This map is its own chunk, loaded only when a phone field appears; each picture is
// a separate file the browser fetches only when it is shown.
const files = import.meta.glob('/node_modules/flag-icons/flags/4x3/*.svg', { eager: true, query: '?url', import: 'default' });

export const flags = Object.fromEntries(
    Object.entries(files).map(([path, url]) => [path.slice(-6, -4).toUpperCase(), url]),
);
