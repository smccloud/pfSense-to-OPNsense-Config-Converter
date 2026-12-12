# pfSense to OPNsense Config Converter

A privacy-first, browser-only web application for converting a pfSense `config.xml` backup into an OPNsense-compatible `config.xml` backup.

The configuration file is never uploaded. Parsing, conversion, validation, reporting, and file generation all happen locally in the browser.

> **Status:** Specification and design phase. The production converter is not implemented yet.

> **Deployment target:** Static files on standard shared Linux hosting (Apache or LiteSpeed, SFTP/control-panel deployment). No Node.js, PHP, database, or server-side runtime is required.

---

## Why this exists

Migrating a firewall by hand is slow and easy to get wrong. A client-side converter can carry over the common configuration while keeping passwords, private keys, VPN secrets, and network topology on the administrator's own machine.

This project is designed around one non-negotiable rule:

> **Configuration data never leaves the browser.**

There is no upload endpoint, backend, database, account system, analytics service, or remote conversion API. The static host serves application assets only.

---

## Planned workflow

1. **Open** a pfSense `config.xml` from the local device.
2. **Review** the detected configuration and confirm interface mappings.
3. **Convert** supported sections entirely in the browser.
4. **Review** the compatibility report and download the generated OPNsense file.

The application is intended as a careful migration aid, not a guaranteed one-click migration. Unsupported sections are reported rather than silently copied.

---

## Privacy guarantees

- No configuration bytes are sent over the network.
- No configuration data is stored in cookies, `localStorage`, `sessionStorage`, IndexedDB, or the Cache API.
- No analytics, telemetry, session replay, or third-party scripts.
- No external fonts, icon CDNs, or runtime dependencies.
- Processing happens in browser memory and is discarded when the session is cleared.
- The site works offline after the application shell has loaded.
- A standalone offline build is planned for users who want to run the converter without any web server.

The static host can still see normal request metadata for application assets, such as an IP address and the requested file. It never receives the selected configuration.

See [SPECIFICATION.md](SPECIFICATION.md) for the full privacy and security requirements.

---

## Scope at a glance

The conversion goal is maximum safe coverage: convert as much of the source configuration as possible, including through guided manual mapping where the target needs values that cannot be known in advance. Every partial, mapped, or omitted item must appear in the compatibility report.

| Area | Intended support |
| --- | --- |
| System identity, DNS, NTP, timezone | Convert as much as possible; review target-specific settings |
| Interfaces, VLANs, bridges, LAGGs | Convert as much as possible; mandatory manual NIC mapping |
| Gateways and static routes | Convert as much as possible; manually review unsupported combinations |
| DHCPv4, DHCPv6, router advertisements | Convert as much as possible; manually review advanced options |
| DNS Resolver and host overrides | Convert as much as possible; manually review unsupported directives |
| Aliases | Convert |
| Firewall rules and schedules | Convert as much as possible; unresolved rules are disabled and reported |
| NAT port forwards and outbound NAT | Convert as much as possible; manually review advanced cases |
| Certificates, CAs, and CRLs | Convert as much as possible; review and reissue where needed |
| Local users and groups | Convert identities and group membership; manually reset passwords and API keys |
| OpenVPN and IPsec | Convert as much as possible; manually validate tunnels and certificates |
| Installed packages, traffic shaping, HA sync, captive portal | Manually map where a safe target equivalent exists; otherwise report and configure manually |
| Logs, leases, states, graphs, widgets | Runtime or non-configuration data; not converted |

Maximum coverage is not the same as a lossless migration. The report identifies every manual, partial, or omitted item. Manual mapping is mandatory where target-specific values cannot be determined safely, especially physical interface names.

Source and target support is versioned. The primary target is OPNsense 26.7.x, with pfSense CE 2.7.x, 2.8.x, and 2.9.x as the primary source baselines.

---

## Repository contents

```text
.
├── README.md
├── SPECIFICATION.md
├── docs/
│   ├── UI-DESIGN.md                     UI direction, screens, components, and tokens
│   ├── ui-mockup.html                   Self-contained interactive design prototype
│   ├── ui-mockup-open.png               Open screen preview
│   ├── ui-mockup-review.png             Review and mapping screen preview
│   ├── ui-mockup-report.png             Report and download screen preview
│   ├── ui-mockup-mobile.png             Mobile layout preview
│   └── DEPLOYMENT-SHARED-HOSTING.md     Static deployment and hosting guide
└── tools/
    └── hosting-check/                   Deployable shared-hosting diagnostic
        ├── index.html                   Hosting readiness page
        ├── .htaccess                    Diagnostic headers and probe config
        ├── hosting-probe.php            Optional read-only PHP probe
        ├── probe.*                      MIME, compression, and cache probes
        ├── listing-probe/               Directory-listing probe
        ├── preview.png                  Page preview
        └── README.md                    Deployment and interpretation guide
```

---

## View the UI design

The prototype is a single HTML file with no build step, external assets, or network calls.

Open [`docs/ui-mockup.html`](docs/ui-mockup.html) directly in a browser, or serve it locally:

```powershell
Start-Process .\docs\ui-mockup.html
```

The prototype uses synthetic demo data and simulates the workflow. It does not parse or convert a real configuration.

Design rationale, screen descriptions, component behavior, and accessibility notes are in [`docs/UI-DESIGN.md`](docs/UI-DESIGN.md).

### UI preview

![Open configuration screen](docs/ui-mockup-open.png)

![Compatibility report screen](docs/ui-mockup-report.png)

Additional screens: [source and interface mapping](docs/ui-mockup-review.png) and [mobile layout](docs/ui-mockup-mobile.png).

---

## Run on shared Linux hosting

The production build is plain static output. It is intended to be uploaded to a normal shared Linux host and served from Apache or LiteSpeed with no application server.

- No Node.js, PHP, Python, database, cron job, or background worker at runtime.
- Deploy the contents of `dist/` over SFTP or through the hosting control panel.
- Use relative asset paths so the app works at a domain root or in a subdirectory.
- Use `.htaccess` for MIME types, caching, and security headers where supported.
- Keep HTTPS enabled; a service worker and offline support require a secure context.
- Choose a host that does not inject analytics or advertising scripts.
- Do not create or deploy any upload or conversion endpoint.

Full instructions, a sample `.htaccess`, and a deployment verification checklist are in [`docs/DEPLOYMENT-SHARED-HOSTING.md`](docs/DEPLOYMENT-SHARED-HOSTING.md).

### Check the host before deploying

A standalone diagnostic page is available in [`tools/hosting-check`](tools/hosting-check/README.md). Upload it temporarily and open it in a browser to check:

- HTTPS and security headers
- MIME types, compression, and caching
- `.htaccess` / `mod_headers` behavior
- Directory listing and `.htaccess` exposure
- Service worker and browser capabilities
- External runtime assets in the app shell
- Optional PHP version, modules, extensions, and limits

It makes only same-origin requests, has no file input, does not read a configuration, and stores nothing on the server. Delete the directory after use, especially the optional `hosting-probe.php`.

---

## Planned architecture

```text
Static host (application assets only)
        |
        v
Browser
  ├── UI shell and session controller
  ├── Local file input and Blob download
  └── Web Worker
        ├── Safe XML parser
        ├── Source validator
        ├── Whitelisted section mappers
        ├── Reference remapper
        ├── Compatibility report builder
        └── Target XML serializer
```

Planned implementation:

- TypeScript
- Static HTML/CSS output
- Dedicated Web Worker for conversion
- Bundled, pinned XML parser with DTD and external entities disabled
- No runtime network dependencies
- Relative asset paths for shared-hosting subdirectory deployments
- Apache/LiteSpeed `.htaccess` for headers, MIME types, and caching
- Strict CSP, including `connect-src 'none'`

---

## Documentation

- [Product and technical specification](SPECIFICATION.md)
- [UI design](docs/UI-DESIGN.md)
- [Interactive UI prototype](docs/ui-mockup.html)
- [Shared Linux hosting deployment guide](docs/DEPLOYMENT-SHARED-HOSTING.md)
- [Shared hosting check utility](tools/hosting-check/README.md)

---

## Roadmap

### Phase 1: Foundation

- Project scaffold and static build
- Safe XML parser and source validation
- Core conversion mappers
- Interface mapping workflow
- Compatibility report
- Local download flow

### Phase 2: Hardening

- Expanded firewall, NAT, DHCP, DNS, certificate, and VPN coverage
- OPNsense import verification suite
- Automated privacy and network-isolation tests
- Accessibility and cross-browser validation

### Phase 3: Distribution

- Shared Linux hosting build and `.htaccess` validation
- Offline PWA
- Standalone single-file build
- Release checksums and self-hosting guidance
- Additional validated source and target versions

---

## Contributing

The project is in its design phase, so the most useful contributions are:

- Sanitized pfSense fixtures for conversion tests
- Notes on pfSense-to-OPNsense schema differences
- Review of the compatibility matrix
- UI, accessibility, and privacy review
- OPNsense import test results

> **Issue tracking:** GitHub issues will be synchronized to OpenProject. Keep issue titles and descriptions clear and free of secrets, credentials, private keys, public IP addresses, and other sensitive configuration data.

Do not commit real credentials, private keys, public IP addresses, customer identifiers, or unsanitized configuration backups.

---

## Security

Please do not report security issues in a public issue with sensitive details. Use the repository host's private security-reporting mechanism if available, or contact the maintainer directly.

The core security invariant is simple: no configuration data may be transmitted, persisted server-side, or leaked into reports and logs.

---

## Disclaimer

This project is not affiliated with or endorsed by Netgate or Deciso. pfSense and OPNsense are trademarks of their respective owners.

The generated configuration is a migration aid, not a guarantee. Firewall configuration affects security and connectivity. Review the compatibility report, test on non-production hardware, keep console access available, and retain the original pfSense backup until the OPNsense installation is fully validated.

Generated configuration files can contain passwords, private keys, pre-shared keys, and other secrets. Store and transmit them securely.
