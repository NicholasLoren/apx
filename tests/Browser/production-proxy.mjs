// Serves the app the way production does, for Lighthouse in CI (T-04, NFR-12):
// `php artisan serve` sends everything uncompressed and without cache headers,
// which makes a slow-4G run measure the dev server, not the site. This proxy adds
// what public/.htaccess asks the production server for: gzip for text, and a
// year's immutable cache for the hashed files in /build/assets and the fonts.
//
//   node tests/Browser/production-proxy.mjs [listen port] [app url]
//   node tests/Browser/production-proxy.mjs 8001 http://127.0.0.1:8000
import http from 'node:http';
import zlib from 'node:zlib';

const port = Number(process.argv[2] ?? 8001);
const target = new URL(process.argv[3] ?? 'http://127.0.0.1:8000');
const TEXT = /^(text\/|application\/(javascript|json|xml|manifest\+json)|image\/svg\+xml)/;

http.createServer((req, res) => {
    // Keep the browser's Host: Laravel builds asset URLs from it, and they must come back through here.
    const headers = { ...req.headers };
    delete headers['accept-encoding']; // the proxy compresses, like the web server
    const upstream = http.request({ host: target.hostname, port: target.port, path: req.url, method: req.method, headers }, (up) => {
        const out = { ...up.headers };
        if (req.url.startsWith('/build/assets/') || /\.woff2?$/.test(req.url.split('?')[0])) {
            out['cache-control'] = 'public, max-age=31536000, immutable';
        }
        const type = String(up.headers['content-type'] ?? '');
        if (TEXT.test(type) && /\bgzip\b/.test(String(req.headers['accept-encoding'] ?? '')) && !up.headers['content-encoding']) {
            delete out['content-length'];
            out['content-encoding'] = 'gzip';
            out.vary = 'Accept-Encoding';
            res.writeHead(up.statusCode, out);
            up.pipe(zlib.createGzip({ level: 6 })).pipe(res);
        } else {
            res.writeHead(up.statusCode, out);
            up.pipe(res);
        }
    });
    upstream.on('error', () => { res.writeHead(502); res.end('upstream unavailable'); });
    req.pipe(upstream);
}).listen(port, '127.0.0.1', () => console.log(`production-like proxy on http://127.0.0.1:${port} → ${target.origin}`));
