/*
 * Hosting Check probe JavaScript.
 *
 * This file is intentionally small but large enough to be a useful compression
 * probe. It is loaded by the hosting-readiness page to inspect the response
 * Content-Type, Content-Encoding, Cache-Control, and related headers.
 *
 * It has no side effects and does not read files, cookies, storage, or user data.
 *
 * The repeated text below makes the file compressible. A host that enables
 * gzip, Brotli, or deflate should return a Content-Encoding header for this
 * response. A host that does not compress it should still serve the file with
 * the correct JavaScript MIME type.
 *
 * ---------------------------------------------------------------------------
 * Shared hosting readiness check.
 *
 * A static deployment does not need an application server, a database, or a
 * server-side conversion endpoint. The browser reads the selected configuration
 * locally, performs the conversion in a Web Worker, and creates the download
 * from a Blob. The host only serves assets.
 *
 * The checks on the hosting page are deliberately read-only. They inspect
 * browser capabilities and same-origin HTTP response metadata. No check writes
 * files, creates sessions, sets cookies, or persists results. The optional PHP
 * probe reports environment details in JSON and must be deleted after use.
 *
 * The application assets must be served over HTTPS. A service worker requires a
 * secure context. The production app should send a content security policy with
 * connect-src 'none' so accidental network calls fail closed. It should also
 * send nosniff, no-referrer, a restrictive permissions policy, frame protection,
 * and same-origin resource policies.
 *
 * MIME types matter. JavaScript should be served as text/javascript or
 * application/javascript. JSON should be application/json. A web app manifest
 * should be application/manifest+json. SVG should be image/svg+xml. Incorrect
 * MIME types can prevent modules, workers, manifests, or icons from loading.
 *
 * Compression and caching are optional but recommended. Compression reduces
 * transfer size for HTML, CSS, JavaScript, JSON, SVG, and manifests. Fingerprinted
 * assets can be cached for a long time. The HTML shell and service worker should
 * be revalidated or served with no-cache headers.
 *
 * The hosting page also tests whether .htaccess can add a response header, whether
 * directory listing is disabled, and whether an optional PHP environment probe is
 * present. Shared hosts vary widely. Apache and LiteSpeed usually honor .htaccess
 * when overrides are enabled. Nginx hosts need equivalent server configuration.
 *
 * This comment is intentionally verbose so the response is large enough to
 * exercise compression without adding a separate test binary. The actual code
 * below is intentionally inert.
 */

export const probe = Object.freeze({
  name: "hosting-check",
  version: 1,
  purpose: "Response-header and compression probe",
  sideEffects: false
});

export function getProbeInfo() {
  return {
    name: probe.name,
    version: probe.version,
    sideEffects: probe.sideEffects,
    timestamp: new Date().toISOString()
  };
}
