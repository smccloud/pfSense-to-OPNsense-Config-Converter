# Shared Hosting Check

A temporary, read-only diagnostic page for shared Linux hosting.

It answers the practical deployment questions for this project:

- Is the site served over HTTPS?
- Does the host apply the expected security headers?
- Are JavaScript, JSON, CSS, SVG, and web-manifest files served with usable MIME types?
- Is compression enabled?
- Are static assets cacheable?
- Is `.htaccess` / `mod_headers` working?
- Is directory listing disabled?
- Is `.htaccess` publicly readable?
- Does the host support service workers and the other browser APIs the converter needs?
- Is there an external script or asset in the application shell?
- What PHP version, modules, extensions, and limits are available?
- Does this utility itself avoid cookies, storage, and external requests?

The page does **not** accept a firewall configuration. It does not parse or convert a configuration. It does not store results on the server.

![Shared hosting check page](preview.png)

---

## Deploy it

Upload the entire `hosting-check` directory to the shared host, preferably under a temporary path:

```text
public_html/
├── index.html                 production app (when deployed)
├── assets/
└── hosting-check/
    ├── index.html
    ├── .htaccess
    ├── probe.*
    ├── listing-probe/
    └── hosting-probe.php      optional
```

Ensure hidden files are included when uploading. The diagnostic relies on `.htaccess` to add a test header, MIME types, cache rules, and a relaxed CSP for the utility. If your FTP client hides dotfiles, enable hidden files or upload `.htaccess` separately.

Then open:

```text
https://example.com/hosting-check/
```

The checks do not run automatically. Press **Run checks** when you are ready, so simply opening the page does not generate probe requests.

If the utility is inside the application directory, the default application path `../` points at the app. If the utility is elsewhere, enter the app directory, for example:

```text
/pfsense-to-opnsense/
```

Do not deploy this utility at the application root. If the application path resolves back to the utility itself, the page reports that as a failure because the result would only describe the diagnostic's own headers, not the production app.

Run the checks, optionally download the JSON report, then **delete the entire `hosting-check` directory**.

---

## What is checked

### Browser capabilities

- Secure context / HTTPS
- File and `FileReader` APIs
- Blob and object URLs
- Web Workers
- `TextDecoder`
- `DOMParser`
- Download attribute
- Service Worker API
- Web Crypto and `CompressionStream` (informational)

### Transport

- HTTPS
- HTTP protocol version
- Server and `X-Powered-By` headers
- HTML content type
- Shell cache policy
- `noindex` header on the temporary utility

### Application deployment

- Application path is reachable
- HTML content type
- Content Security Policy presence and key directives:
  - `connect-src 'none'`
  - `script-src`
  - `style-src`
  - `default-src`, `object-src`, `base-uri`
  - `frame-ancestors`, `form-action`
- `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`
- `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy`
- Frame protection and HSTS
- Service worker asset and web app manifest
- External runtime assets in the application HTML

The external-asset check is intentionally conservative. It parses the app HTML and looks at common `src`/`href` attributes. It cannot prove that every bundled JavaScript file is free of network calls. The production CSP is the enforcement mechanism.

### Static asset delivery

- `.htaccess` / `mod_headers` by checking for a custom header
- JavaScript MIME type
- CSS MIME type
- JSON MIME type
- SVG MIME type
- Web app manifest MIME type
- Compression via `Content-Encoding`
- Cache policy via `Cache-Control`
- `.htaccess` is not publicly readable
- Directory listing is disabled

### Optional PHP probe

If `hosting-probe.php` is present and PHP is enabled, the page reports:

- PHP version and SAPI
- Server software
- Apache modules when the host exposes them
- Common extensions
- OPcache status
- PHP limits
- `allow_url_fopen`, `open_basedir`, and disabled functions
- Whether the utility directory is writable
- Free disk space

PHP is **not required** by the converter. This section is included so the utility can answer broader shared-hosting questions.

The probe is read-only:

- No writes
- No sessions
- No cookies
- No `phpinfo()` page
- No configuration data
- No user data

Delete `hosting-probe.php` immediately after use. A public environment probe is a security and information-disclosure risk.

---

## Interpreting the results

| Status | Meaning |
| --- | --- |
| Pass | The expected capability or header is present. |
| Warning | The site may work, but a recommended or security-related capability is missing. |
| Fail | A required capability failed. Fix it before relying on the deployment. |
| Info | Informational. No action is necessarily required. |

Common outcomes:

- **`.htaccess` header missing** - The host may disable `.htaccess`, or `mod_headers` may be unavailable. Use the control panel header tools or a meta CSP fallback. Confirm with the host.
- **Wrong JavaScript or manifest MIME type** - Workers, modules, or installability may fail. Add MIME types in `.htaccess` or ask the host.
- **No compression** - The app still works. Enable gzip or Brotli if available.
- **No cache headers** - The app still works, but every visit reloads assets. Use cache headers for static assets.
- **Directory listing enabled** - Disable autoindex. Do not expose file names or directory contents.
- **CSP missing or `connect-src` not `none`** - The production app should fail closed. Add the recommended CSP from the deployment guide.
- **External assets found** - Remove external scripts, styles, fonts, images, or frames. They can leak data and break the privacy guarantee.
- **PHP source exposure** - If the probe source is served as text, delete it immediately and ask the host to disable PHP source exposure for that directory.
- **Every fetch fails** - A host-level CSP may block same-origin fetches. Allow `connect-src 'self'` for the temporary utility directory, or ensure the utility `.htaccess` is being applied. Do not weaken the production app's `connect-src 'none'`.

---

## Security and privacy

- The utility has no file input.
- It makes only same-origin requests.
- It does not use cookies or browser storage for its own state.
- It does not transmit results anywhere.
- It creates the downloadable report locally with a Blob.
- It does not include configuration data because it never reads a configuration.
- The optional probe returns environment metadata only.

The utility directory uses a relaxed CSP compared with the production app because the diagnostic page uses inline styles and scripts. The production app must keep its stricter CSP. Do not merge this utility's `.htaccess` into the production app.

---

## Cleanup

1. Download the report if you want to keep it locally.
2. Delete `hosting-probe.php`.
3. Delete the entire `hosting-check` directory.
4. Confirm the URL returns 404.
5. Remove any temporary exceptions or firewall rules created for the diagnostic.

The production converter is a static app. It does not need this directory, PHP, a database, or any upload endpoint.

---

## Related documentation

- [Shared hosting deployment guide](../../docs/DEPLOYMENT-SHARED-HOSTING.md)
- [Product and technical specification](../../SPECIFICATION.md)
- [UI design](../../docs/UI-DESIGN.md)
- [Project README](../../README.md)
