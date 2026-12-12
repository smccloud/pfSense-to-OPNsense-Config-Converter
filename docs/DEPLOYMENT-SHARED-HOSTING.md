# Deploying to Shared Linux Hosting

## Target environment

The production application is a static site. It is designed to run from ordinary shared Linux hosting without any server-side runtime for the converter.

Typical supported environment:

- Shared Linux hosting such as cPanel, Plesk, or a managed Apache/LiteSpeed host.
- Apache 2.4 or LiteSpeed with `.htaccess` support.
- HTTPS with a valid certificate.
- SFTP, FTP, or the hosting control panel's file manager for deployment.
- No Node.js, PHP, Python, Ruby, database, cron job, Redis, or background worker required at runtime.
- No server-side upload directory or conversion API.

If the host uses Nginx without `.htaccess`, the same static files can be served, but the header, MIME-type, and caching rules must be configured in the Nginx site configuration instead.

---

## 1. Why shared hosting is sufficient

All conversion work happens in the browser:

```text
Static host
  └── serves HTML, CSS, JavaScript, icons, manifest, service worker
          │
          ▼
User's browser
  ├── reads the selected config.xml from local disk
  ├── parses and converts it in a Web Worker
  └── creates the OPNsense download as a local Blob
```

The shared host never receives the selected configuration. It has no upload endpoint, no conversion API, no database, and no server-side storage for user files.

The static application files themselves are of course stored on the host. That is not user configuration data.

---

## 2. Build locally, deploy static output

Build the application on a development machine, not on the shared host.

```powershell
npm ci
npm run build
```

Upload the contents of the build output directory, usually `dist/`, to the target web directory.

Do **not** upload:

- `node_modules/`
- `.git/`
- source files that are not needed at runtime
- test fixtures containing real configuration data
- local environment files
- build caches

Recommended deployment artifact:

```text
dist/
├── index.html
├── assets/
│   ├── app.<hash>.js
│   ├── app.<hash>.css
│   └── ...
├── icons/
├── manifest.webmanifest
├── sw.js
└── .htaccess
```

If the build system emits source maps, decide deliberately whether to publish them. They contain application code only, never configuration data, but they are not required in production.

---

## 3. Directory placement

The app must work both at a domain root and in a subdirectory.

Examples:

```text
https://tools.example.com/
https://example.com/pfsense-to-opnsense/
```

Requirements:

- Use relative URLs for application assets (`./assets/...`), not root-absolute URLs (`/assets/...`), unless the deployment path is fixed and documented.
- Register the service worker with a relative URL so its scope is the application directory.
- Do not use client-side routes that require a server rewrite. The converter is a single-page state flow, not a routed multi-page app.
- Keep the app in its own directory when deployed under a subpath.

If using Vite, a relative base is usually appropriate:

```ts
// vite.config.ts
export default defineConfig({
  base: "./",
  // ...
});
```

For a fixed subdirectory, an explicit base is also acceptable:

```ts
base: "/pfsense-to-opnsense/",
```

Choose one strategy and test the deployed path.

---

## 4. Apache / LiteSpeed configuration

Place the following `.htaccess` file in the application directory. It assumes the host allows `.htaccess` overrides.

```apache
# Shared Linux hosting configuration
# Apache 2.4 / LiteSpeed

<IfModule mod_autoindex.c>
  Options -Indexes
</IfModule>
DirectoryIndex index.html

# Correct MIME types for static assets
AddType text/html .html
AddType text/css .css
AddType text/javascript .js
AddType application/json .json
AddType application/manifest+json .webmanifest
AddType image/svg+xml .svg
AddType image/png .png
AddType image/webp .webp
AddType font/woff2 .woff2

# Security headers
<IfModule mod_headers.c>
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "no-referrer"
  Header always set X-Frame-Options "DENY"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=(), serial=()"
  Header always set Cross-Origin-Opener-Policy "same-origin"
  Header always set Cross-Origin-Resource-Policy "same-origin"
  Header always set Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'; worker-src 'self'; manifest-src 'self'"
  # Enable only after HTTPS is confirmed working:
  # Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</IfModule>

# Compression, when available
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript application/json application/manifest+json image/svg+xml
</IfModule>

# Caching
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType text/html "access plus 0 seconds"
  ExpiresByType text/css "access plus 7 days"
  ExpiresByType text/javascript "access plus 7 days"
  ExpiresByType application/javascript "access plus 7 days"
  ExpiresByType image/svg+xml "access plus 7 days"
  ExpiresByType image/png "access plus 7 days"
  ExpiresByType image/webp "access plus 7 days"
  ExpiresByType font/woff2 "access plus 30 days"
  ExpiresByType application/manifest+json "access plus 1 hour"
</IfModule>

# Never cache the HTML shell or service worker
<IfModule mod_headers.c>
  <FilesMatch "^(index\.html|sw\.js)$">
    Header set Cache-Control "no-cache, no-store, must-revalidate"
  </FilesMatch>
</IfModule>

# Optional hardening: this directory is static only
<FilesMatch "\.(php|phtml|phar|pl|py|cgi|sh)$">
  Require all denied
</FilesMatch>
```

Notes:

- The sample CSP assumes the production build uses external JavaScript and CSS files. If the build emits inline scripts or styles, use CSP hashes or nonces rather than adding `'unsafe-inline'`.
- If assets are fingerprinted with content hashes, they can be cached for a year instead of seven days.
- If the host does not support `mod_headers`, the site can still run, but security headers must be configured through the control panel or a supported fallback. See section 5.
- `Options -Indexes` may be disallowed on some hosts. If it causes a 500 error, wrap it in `<IfModule mod_autoindex.c>` or remove it and confirm directory listing is disabled globally.
- `Require all denied` uses Apache 2.4 syntax. Do not add it if it conflicts with the host's PHP handler configuration; the converter does not need PHP at all.

---

## 5. If custom headers are unavailable

Some shared hosts restrict `mod_headers`, and a few do not expose header controls at all.

Fallback options, in order:

1. Configure headers through the hosting control panel.
2. Ask the host to enable `mod_headers`.
3. Use a `<meta http-equiv="Content-Security-Policy" ...>` tag in `index.html`.
4. Document the reduced assurance and recommend the standalone offline build or self-hosting for high-security users.

A meta-tag CSP can enforce important restrictions such as `connect-src 'none'`, but it cannot enforce `frame-ancestors` or fully enforce `form-action`. Use response headers whenever possible.

Even without headers, the application code must contain no network calls and no upload path. Headers are defense in depth, not the primary privacy mechanism.

---

## 6. HTTPS and the service worker

- Use HTTPS on the production domain.
- A service worker requires a secure context: HTTPS or `localhost`.
- If the site is served over plain HTTP, the core converter can still work, but offline support and installability should be disabled gracefully.
- The service worker must cache only the application shell and static assets.
- The service worker must never cache selected files, generated XML, report data, or Blob URLs.
- Serve `sw.js` with `Cache-Control: no-cache`.
- Register the worker with a relative URL so it works under a subdirectory.

A typical registration pattern:

```ts
if ("serviceWorker" in navigator) {
  window.addEventListener("load", () => {
    navigator.serviceWorker.register("./sw.js").catch(() => {
      // Offline support is optional; do not break the app.
    });
  });
}
```

If the app is not served from a secure context, skip registration.

---

## 7. Hosting provider requirements

Choose a host that meets these conditions:

- Serves files over HTTPS with a valid certificate.
- Does not inject analytics, advertisements, banners, or other scripts into HTML responses.
- Allows `.htaccess` or provides equivalent header and MIME-type control.
- Allows the required static file types, including `.webmanifest` and `.js`.
- Does not require PHP or a database for the site to function.
- Does not impose a server-side upload limit that matters. The app does not upload configuration files.
- Provides enough storage and bandwidth for static assets.
- Permits a service worker and does not rewrite or block `sw.js`.
- Does not add cookies or tracking scripts at the host level.

A free host that injects scripts is not suitable for this project.

---

## 8. No server-side storage checklist

Before publishing, confirm:

- There is no `upload.php`, `/api/upload`, `/convert`, or similar endpoint.
- There are no HTML forms with an `action` that submits configuration data.
- There is no server-side database or file-upload directory.
- The application does not call `fetch`, `XMLHttpRequest`, `sendBeacon`, WebSockets, or server-sent events during file loading or conversion.
- No configuration data is written to server logs. There is no request that carries it.
- The app sets no cookies.
- Browser `localStorage`, `sessionStorage`, IndexedDB, and the Cache API contain no user configuration or generated XML.
- The service worker cache contains only application assets.
- The privacy notice is visible near the file input and in the footer.

---

## 9. Use the hosting check utility

A temporary diagnostic page is included in [`tools/hosting-check`](../tools/hosting-check/README.md).

1. Upload the `hosting-check` directory to the shared host under a temporary path. Include the hidden `.htaccess` file and the `listing-probe` directory.
2. Open the utility over HTTPS.
3. Set the application directory, usually `../` when the utility is inside the app directory.
4. Run the checks.
5. Download the JSON report if useful.
6. Delete the entire utility directory, especially `hosting-probe.php`.

The utility checks HTTPS, security headers, MIME types, compression, caching, `.htaccess`, directory listing, service workers, external app assets, and optional PHP capabilities. It makes only same-origin requests, has no file input, does not read a configuration, and does not store results on the server.

Do not leave the utility or the PHP probe deployed. The production application does not need them.

---

## 10. Deployment steps

1. Run the production build locally.
2. Run the test suite, including the network-isolation and persistence checks.
3. Confirm the build has no external runtime dependencies.
4. Upload the contents of `dist/` to the target directory using SFTP, FTP, or the hosting file manager.
5. Upload or merge the `.htaccess` configuration.
6. Confirm the domain uses HTTPS.
7. Open the deployed site at the exact production URL, including any subdirectory.
8. Verify the service worker scope and cache contents.
9. Run the verification checklist below.
10. Keep the previous deployment available for rollback.

---

## 11. Verification checklist

### Basic

- [ ] The site loads over HTTPS.
- [ ] `index.html` is served at the intended path.
- [ ] All assets load from the same origin.
- [ ] There are no 404s for JavaScript, CSS, icons, or the manifest.
- [ ] The page works in the latest Chrome, Edge, Firefox, and Safari.
- [ ] The page works at 320 px width and 200% zoom.
- [ ] Keyboard-only navigation works.

### Privacy

- [ ] DevTools shows no requests other than same-origin application assets.
- [ ] No analytics, font, icon, or CDN requests exist.
- [ ] Opening a configuration produces no network requests.
- [ ] Converting a configuration produces no network requests.
- [ ] No cookies are set.
- [ ] No configuration data appears in `localStorage`, `sessionStorage`, IndexedDB, or CacheStorage.
- [ ] The service worker caches only app-shell assets.
- [ ] The generated file is created from a local Blob.
- [ ] The object URL is revoked after download.
- [ ] The report never displays secret values.

### Hosting

- [ ] `Content-Security-Policy` and related headers are present, or the fallback is documented.
- [ ] `connect-src 'none'` is active.
- [ ] Directory listing is disabled.
- [ ] `sw.js` is served with no-cache headers.
- [ ] The service worker scope is the application directory.
- [ ] The host does not inject scripts or banners.
- [ ] MIME types are correct for `.js`, `.webmanifest`, and icons.
- [ ] There is no server-side upload endpoint.
- [ ] The host's PHP handler, if present, is not used by this application.

### Offline

- [ ] After one successful load, the app opens with the network disabled.
- [ ] The app can convert a file while offline.
- [ ] The app does not attempt to restore a previously selected file after reload.
- [ ] The standalone build, if provided, runs directly from local storage.

---

## 12. Rollback

Because the application stores no user data on the server:

- Roll back by restoring the previous static build.
- No database restore is required.
- No uploaded files need to be recovered.
- Users may need to refresh the page or clear the old service worker if a cache update is delayed.

Version the service worker and test updates before changing production.

---

## 13. Related documents

- [Product and technical specification](../SPECIFICATION.md)
- [UI design](UI-DESIGN.md)
- [UI prototype](ui-mockup.html)
- [Shared hosting check utility](../tools/hosting-check/README.md)
- [README](../README.md)
