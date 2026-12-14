// Dashboard shell (D-11): icon-only menu on desktop and closed groups are
// remembered on this device; the phone drawer closes on Escape and navigation.
const read = (key, fallback) => {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? fallback;
    } catch {
        return fallback;
    }
};
const write = (key, value) => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {}
};

export default () => ({
    drawer: false,
    rail: read('apx-dash-rail', false),
    closed: read('apx-dash-closed', []),

    toggleRail() {
        this.rail = !this.rail;
        write('apx-dash-rail', this.rail);
    },

    toggleGroup(group, open) {
        this.closed = open ? this.closed.filter((g) => g !== group) : [...new Set([...this.closed, group])];
        write('apx-dash-closed', this.closed);
    },
});
