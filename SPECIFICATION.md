# pfSense to OPNsense Configuration Converter

## Product and Technical Specification

| Field | Value |
| --- | --- |
| Document status | Draft for implementation |
| Version | 1.0 |
| Date | 2026-12-12 |
| Product type | Static, browser-only web application deployed to shared Linux hosting |
| Primary outcome | Convert a pfSense `config.xml` backup into an OPNsense-compatible `config.xml` backup without sending the configuration to a server |
| Working title | pfSense to OPNsense Config Converter |

---

## 1. Summary

The product is a static website that lets a user open a pfSense configuration backup, review what can and cannot be converted, and download an OPNsense-compatible configuration backup.

All parsing, conversion, validation, reporting, and file generation happen inside the user's browser. The configuration file is never uploaded, transmitted, logged, or stored on a server. The website has no backend conversion API, no database, no accounts, and no analytics.

The application is intended for administrators who are migrating from pfSense to OPNsense and who need a safe starting point, not a guaranteed one-click migration. Because pfSense and OPNsense have diverged, the product must be transparent about unsupported and lossy conversions.

### 1.1 Why this exists

Moving firewall configuration by hand is slow and error-prone. A client-side converter reduces effort while keeping highly sensitive configuration data, including passwords, private keys, VPN secrets, and network topology, on the administrator's own machine.

### 1.2 Product principles

1. **Privacy by architecture.** No configuration data can reach a server because no upload or conversion endpoint exists.
2. **Explicit compatibility.** Every unsupported, partial, or lossy conversion is reported.
3. **Safe failure.** The application never produces a partial or misleading download.
4. **Local-only processing.** The application works after the initial page load, including offline.
5. **Review before import.** The user sees a compatibility report and interface mapping before downloading.
6. **No hidden persistence.** Configuration data exists only in browser memory for the current session.

---

## 2. Goals and Non-Goals

### 2.1 Goals

- Open a pfSense XML backup from the local filesystem using a file picker or drag and drop.
- Detect the source version and reject malformed, non-pfSense, or unsafe files.
- Convert the commonly used pfSense configuration sections into OPNsense XML.
- Provide a guided physical interface mapping step because NIC names often differ between the source and target hardware.
- Produce a detailed compatibility report with counts, warnings, unsupported features, and remediation guidance.
- Generate a downloadable OPNsense `config.xml` that imports into a clean OPNsense installation.
- Guarantee that no configuration bytes, filenames, report contents, or derived data are sent to or stored on a server.
- Work offline after the application shell has loaded.
- Meet WCAG 2.2 AA accessibility requirements.

### 2.2 Non-goals

- Applying the configuration directly to a remote OPNsense device.
- Discovering the target device's network interfaces.
- Migrating third-party package configuration such as pfBlockerNG, Suricata, HAProxy, FRR, or ntopng.
- Guaranteeing a lossless or fully automatic migration.
- Migrating passwords, API keys, or SSH host keys.
- Supporting encrypted or password-protected backups in v1.
- Providing cloud storage, user accounts, conversion history, or sharing links.
- Providing legal, security, or operational certification of the generated configuration.
- Supporting pfSense or OPNsense versions outside the declared compatibility matrix without warnings.

---

## 3. Users and Primary Journeys

### 3.1 Primary user

A network administrator or homelab operator who:

- Has a pfSense backup file.
- Has installed or is preparing a clean OPNsense system.
- Understands firewall and network concepts.
- Wants to avoid manually rebuilding rules, aliases, DHCP reservations, and interface configuration.
- Is unwilling to upload a sensitive firewall configuration to a third-party service.

### 3.2 Primary journey

1. The user opens the website.
2. The user sees a prominent statement that the file stays in the browser.
3. The user selects or drops a pfSense `config.xml`.
4. The application parses the file locally and displays a source summary.
5. The application shows detected logical interfaces and asks the user to confirm or change target NIC names.
6. The user starts conversion.
7. The application displays the compatibility report.
8. If there are warnings, the user must acknowledge them before download.
9. The user downloads the generated OPNsense `config.xml`.
10. The user clears the session or closes the tab. No server-side copy exists.

### 3.3 Secondary journeys

- **Inspect before converting:** Review detected hostname, domain, interface count, rule count, and unsupported sections.
- **Revise mapping:** Change an interface mapping and regenerate without reselecting the file.
- **Abort:** Cancel a conversion in progress and clear all input.
- **Offline use:** Reload the installed PWA or standalone build without internet access and convert a file.
- **Self-host:** Serve the static build from an internal web server with no external dependencies.

---

## 4. Privacy and Trust Model

This section is normative. A change that violates these requirements is a release blocker.

### 4.1 Server-side data prohibition

- The application MUST NOT provide an upload endpoint, conversion API, form submission endpoint, WebSocket, or any other path that transmits configuration data to a server.
- The application MUST NOT use `fetch`, `XMLHttpRequest`, `sendBeacon`, WebSockets, server-sent events, or remote workers during file loading or conversion.
- Configuration bytes, decoded text, filenames, hostnames, IP addresses, report contents, and generated XML MUST NOT be sent in any network request.
- The static host MUST NOT receive configuration data. It only serves application assets.
- There MUST be no backend database, object storage, queue, function, or server-side log that can contain configuration data.
- Error reporting and telemetry MUST be disabled. There is no automatic crash or usage reporting in v1.
- No third-party analytics, advertising, session replay, heatmap, tag manager, or A/B testing scripts are permitted.

### 4.2 Browser-side handling

- Configuration data is held only in volatile browser memory while the session is active.
- The application MUST NOT persist configuration data, derived XML, or report data in `localStorage`, `sessionStorage`, IndexedDB, cookies, the Cache API, or the Origin Private File System.
- The service worker, if used, may cache only the application shell and static assets. It MUST NOT cache user-selected files, blobs, generated XML, or report contents.
- The application MUST NOT write configuration data to the browser console.
- Preview values MUST be masked or omitted for secrets, keys, passwords, PSKs, and community strings.
- The compatibility report MUST contain metadata and section paths, never secret values or full rule contents.
- Clipboard access is allowed only after an explicit user action and only for the non-sensitive compatibility report. The generated configuration is downloaded, not copied automatically.
- Object URLs MUST be revoked after download or reset.
- The in-memory representation MUST be released when the user selects **Clear** or opens a new file. The worker processing the file MUST be terminated on clear. The application MUST NOT provide any mechanism to restore a file after the page is reloaded or closed.
- The application MUST provide a visible **Clear input and results** action.

### 4.3 Hosting and logs

- The site MUST be deployable as static files with no server-side application runtime.
- The hosting provider may retain standard HTTP access logs for static asset requests. Those logs MUST NOT contain configuration data. Query strings and request bodies MUST NOT be used to carry configuration data.
- The application MUST NOT set cookies.
- The privacy notice MUST state that the static host can see normal request metadata such as IP address and requested asset, but never the selected configuration file.

### 4.4 Limitations to disclose

The application cannot protect against:

- Browser extensions with permission to read page content.
- A compromised browser or operating system.
- A malicious hosting provider that serves modified application code. Users with high assurance requirements should use the standalone offline build or self-host a verified release.
- A user intentionally sharing the downloaded configuration, which contains secrets.
- Browser crash dumps or OS-level memory capture outside the application's control.

### 4.5 Privacy copy

The primary privacy statement displayed near the file input:

> **Your configuration stays in this browser.** There is no upload, no server-side conversion, no analytics, and no storage. The file is processed locally and discarded when you clear it or close this page.

The app MUST use **Open configuration** or **Select configuration**, not **Upload**, to avoid implying transmission.

---

## 5. Scope and Compatibility

### 5.1 Supported source formats

- pfSense CE 2.7.x, 2.8.x, and 2.9.x XML backups.
- pfSense Plus 24.11 and later, best effort, with a warning if the detected version is outside the validated set.
- File must be a single XML document with a `<pfsense>` root element.
- File must be UTF-8 encoded, optionally with a UTF-8 BOM. Other encodings are rejected with guidance.
- Maximum file size: 32 MiB by default. The limit MUST be enforced before parsing.
- Encrypted, password-protected, truncated, or non-XML files are rejected.

### 5.2 Target output

- OPNsense 26.7.x is the primary validated target.
- OPNsense 26.1.x is best effort and must display a target-version warning.
- Output root element is `<opnsense>`.
- Output uses the target version selected in the conversion options.
- Output is a complete `config.xml`, not a fragment or patch.
- Output is well-formed XML with a UTF-8 declaration, LF line endings, and no BOM.
- The generated file should import through the OPNsense configuration restore interface on a clean installation.

### 5.3 Version handling

- The source version is read from the backup and shown in the source summary.
- The target version defaults to the newest validated OPNsense release supported by the build.
- The user may select a target version from the supported list.
- Unsupported source versions produce a prominent **not validated** warning. Conversion may proceed only after acknowledgment, and unknown sections are omitted with reports.
- The application must never claim that an unvalidated combination is fully supported.

---

## 6. Functional Requirements

### 6.1 File input

| ID | Requirement |
| --- | --- |
| FR-01 | The user can select a file through a native file picker or drag and drop onto a designated drop zone. |
| FR-02 | The accepted file types are `.xml` and XML MIME types. Other extensions may be accepted only if content validation identifies a pfSense XML root. |
| FR-03 | The application rejects empty files, files over 32 MiB, and unreadable files with an actionable error. |
| FR-04 | The application reads the file locally as an `ArrayBuffer`; it does not upload it. |
| FR-05 | A visible status confirms that the file was read locally and was not transmitted. |
| FR-06 | Selecting a new file replaces the current file and clears all previous derived data. |

### 6.2 Validation and source summary

| ID | Requirement |
| --- | --- |
| FR-07 | The application detects and rejects malformed XML with a human-readable error. |
| FR-08 | The application verifies the `<pfsense>` root element. |
| FR-09 | The application extracts source version, hostname, domain, interface count, VLAN count, firewall rule count, NAT rule count, alias count, user count, certificate count, and detected feature sections. |
| FR-10 | Secrets and private keys are never shown in the source summary. |
| FR-11 | Unsupported or unknown top-level sections are listed in the compatibility report. |
| FR-12 | Validation enforces parser safety limits for file size, nesting depth, node count, and expanded text size. |

### 6.3 Interface mapping

| ID | Requirement |
| --- | --- |
| FR-13 | The application lists every logical interface found in the source, such as WAN, LAN, and OPT interfaces. |
| FR-14 | For each interface, the application displays the source physical interface and allows the user to confirm or enter the target physical interface name. |
| FR-15 | The interface mapping step is mandatory. The user must explicitly confirm each mapping, even when the target name is unchanged. |
| FR-16 | VLAN parent interfaces and dependent interfaces are mapped consistently with their parents. |
| FR-17 | Invalid target interface names block conversion with a clear validation message. |
| FR-18 | The interface mapping is used consistently in interfaces, VLANs, gateways, DHCP, firewall rules, NAT, and other interface-referencing sections. |
| FR-19 | A warning explains that target NIC names can be checked from the OPNsense console and that restore may require console interface reassignment. |

### 6.4 Conversion

| ID | Requirement |
| --- | --- |
| FR-20 | Conversion runs entirely in the browser, preferably in a dedicated Web Worker. |
| FR-21 | The UI remains responsive during conversion and shows progress stages. |
| FR-22 | The user can cancel a conversion. Cancellation terminates the worker and discards all in-progress data. |
| FR-23 | Conversion applies a whitelist of supported source sections. Unknown sections are not copied through blindly. |
| FR-24 | The conversion remaps identifiers and cross-references so aliases, rules, NAT, interfaces, gateways, and certificates remain internally consistent. |
| FR-25 | The conversion preserves rule order and disabled/enabled state where the target schema supports it. |
| FR-26 | The converter generates a compatibility report containing counts, dropped sections, partial mappings, disabled rules, and unresolved references. |
| FR-27 | If a blocker occurs, no download is offered. |
| FR-28 | If warnings exist, download is enabled only after the user acknowledges the report. |
| FR-29 | The user can change mapping or target version and reconvert without rereading the original file, while the file remains in memory. |

### 6.5 Output and download

| ID | Requirement |
| --- | --- |
| FR-30 | The generated XML is offered as a browser download with the filename `config-<hostname>-<YYYYMMDD-HHmmss>.xml`. |
| FR-31 | The hostname portion is sanitized to safe filename characters. |
| FR-32 | The download is created from a Blob and object URL generated locally. |
| FR-33 | The object URL is revoked after the download is triggered. |
| FR-34 | The download is disabled when no valid generated XML exists. |
| FR-35 | The application warns that the downloaded file contains secrets such as credentials, private keys, PSKs, and SNMP community strings. |
| FR-36 | A completed download does not automatically clear the session; the user can inspect the report again or choose **Clear**. |

### 6.6 Session controls

| ID | Requirement |
| --- | --- |
| FR-37 | A **Start over** action clears the file, worker, report, mappings, and generated XML. |
| FR-38 | Reloading or closing the tab discards the application's references to the file. No restoration is attempted. |
| FR-39 | The app does not use an unload confirmation that could trap the user. Unsaved output is the user's responsibility. |
| FR-40 | The app displays the current processing state: idle, reading, validating, mapping, converting, complete, or error. |

### 6.7 Offline and installability

| ID | Requirement |
| --- | --- |
| FR-41 | After the first successful load, the application shell must work offline. |
| FR-42 | The application MUST NOT require external fonts, icon CDNs, script CDNs, or remote APIs. |
| FR-43 | A standalone single-file build SHOULD be produced for users who want to run the converter from local storage with no web server at all. |
| FR-44 | Service worker updates must not overwrite a running conversion or lose the current report. |

---

## 7. Conversion Design

### 7.1 Processing pipeline

```text
Local file
  -> size and type checks
  -> ArrayBuffer read
  -> UTF-8 decode with optional BOM handling
  -> safe XML parse with DTD/entities disabled
  -> source validation and introspection
  -> internal source model
  -> interface mapping and conversion options
  -> whitelist section mappers
  -> identifier and reference remapping
  -> target XML construction
  -> well-formedness and referential-integrity validation
  -> compatibility report
  -> local Blob download
```

No stage may perform a network request.

### 7.2 Parser requirements

- Use a bundled, pinned XML parser that does not fetch external resources.
- Disable DTD processing and external entity resolution.
- Reject documents containing a `DOCTYPE` declaration in v1.
- Reject documents with entity declarations, excessive nesting, excessive node counts, or excessive text.
- Enforce limits before or during parsing, not after the full document has been expanded.
- Do not use `eval`, `Function`, dynamic script creation, or HTML parsing for configuration content.
- Avoid assigning untrusted XML element names directly to object properties. Use a node model and `Map`/null-prototype dictionaries to prevent prototype pollution.
- Preserve element order where it affects semantics, especially firewall rules and NAT rules.

Suggested limits:

| Limit | Value |
| --- | --- |
| File size | 32 MiB |
| XML depth | 64 elements |
| Total nodes | 250,000 |
| Single text node | 1 MiB |
| Total decoded text | 64 MiB |
| Conversion wall-clock limit | 30 seconds, with user cancellation |

### 7.3 Internal model

The implementation should parse into a minimal tree rather than manipulating an HTML DOM.

```ts
interface SourceNode {
  name: string;
  attributes: Record<string, string>;
  children: SourceNode[];
  text?: string;
  path: string;
}

interface ConversionIssue {
  code: string;
  severity: "info" | "warning" | "blocker";
  section: string;
  path?: string;
  message: string;
  remediation?: string;
}

interface ConversionOptions {
  targetVersion: string;
  interfaces: Record<string, string>;
  acknowledgeUnvalidatedSource: boolean;
}

interface ConversionStats {
  interfaces: number;
  vlans: number;
  firewallRules: number;
  natRules: number;
  aliases: number;
  dhcpReservations: number;
  users: number;
  certificates: number;
  sectionsConverted: number;
  sectionsDropped: number;
}

interface ConversionResult {
  xml: Uint8Array | null;
  issues: ConversionIssue[];
  stats: ConversionStats;
}
```

### 7.4 Section mapping matrix

**Support levels**

- **Supported:** Common fields are mapped and validated on the target baseline.
- **Partial:** Common cases are mapped; unsupported variants are reported and may be omitted or disabled.
- **Not migrated:** Intentionally dropped with a warning.
- **Blocked:** Prevents generation of a download.

| Source area | v1 support | Behavior |
| --- | --- | --- |
| System identity: hostname, domain, timezone, language, DNS servers, NTP servers | Supported | Map to `<system>` and related target sections. Preserve user-provided text with XML escaping. |
| Web GUI settings, SSH service settings, serial/VGA console settings | Partial | Map safe common settings. Do not copy host keys. Warn about console access and lockout risk. |
| System tunables and sysctl values | Partial | Map recognized tunables; unknown entries are reported and omitted. |
| Logical and physical interfaces | Partial | Require explicit physical NIC mapping. Preserve descriptions and common IP configuration. Warn about target hardware differences. |
| VLANs, bridges, LAGGs, GIF/GRE interfaces | Partial | Map common structures and parent relationships. Unsupported interface types are reported and omitted. |
| PPP, PPPoE, L2TP, PPTP, and similar WAN types | Partial/unsupported | Map only validated PPPoE cases. Unsupported WAN types block a fully automatic conversion and require manual reconfiguration. |
| Gateways, gateway groups, static routes | Supported/Partial | Remap interface references. Report unsupported policy-routing combinations. |
| Virtual IPs and CARP | Partial | Map common IP alias and CARP cases. Warn that HA requires manual review. |
| DHCPv4, DHCPv6, static mappings, router advertisements | Partial | Map pools and reservations with interface remapping. Do not migrate active leases. |
| DNS Resolver (Unbound), DNS forwarder, host overrides | Partial | Map common settings and overrides. Report unsupported advanced options. |
| Aliases | Supported | Preserve alias names where valid, remap references, and report invalid or duplicate names. |
| Firewall rules, floating rules, schedules | Partial | Map common rule fields, preserve ordering and disabled state, remap interfaces, aliases, and gateways. Unresolved rules are disabled and reported. |
| NAT: port forwards, outbound NAT, NPt | Partial | Map common cases and associated rule links. Report unsupported reflection or advanced NAT behavior. |
| UPnP and NAT-PMP | Partial | Map only recognized settings; report unsupported variants. |
| Dynamic DNS | Partial | Map common providers and credentials. Report unsupported provider-specific fields. |
| NTP, syslog, SNMP | Partial | Map common settings. SNMP secrets remain sensitive and are never displayed in the report. |
| Local users and groups | Partial | Map names, descriptions, and group membership. Do NOT migrate passwords, API keys, or session data. Require credential reset and report affected accounts. |
| Authentication servers: LDAP, RADIUS, local auth | Partial | Map common server definitions. Never display bind passwords or shared secrets. Report unsupported authentication options. |
| Certificates, CAs, CRLs | Partial | Copy certificate material and private keys when present, remap references, and warn that the download contains private keys. Reissue or regenerate where validation fails. |
| OpenVPN servers and clients | Partial | Map common certificate-based and shared-key configurations. Report unsupported options. Never include secrets in the report. |
| IPsec tunnels and mobile clients | Partial | Map validated phase 1/phase 2 cases. Warn that IPsec schemas differ and that tunnels require testing. Unsupported modes are omitted with a report. |
| WireGuard and other VPN packages | Not migrated | Report as unsupported; require manual setup. |
| Captive portal | Not migrated | Report and omit. |
| Traffic shaping, limiters, queues | Not migrated | Report and omit. |
| High-availability synchronization | Not migrated | Report and omit. HA must be reconfigured deliberately. |
| Installed packages and package configuration | Not migrated | Report each detected package. Package data is never passed through. |
| RRD data, graphs, logs, state tables, notifications | Not migrated | Omit silently except for a summary note where relevant. These are runtime data, not configuration. |
| DHCP leases, ARP entries, firewall states | Not migrated | Report that runtime state is not part of the backup. |
| Dashboard widgets and layout | Not migrated | Omit. |
| SSH host keys, API keys, web GUI session data | Not migrated | Omit and explain that new keys must be generated. |
| Backup metadata, revision history, authorship | Not migrated | Do not copy source revision metadata into the target file. |

### 7.5 Identifier and reference remapping

The converter must build a remap table for every identifier-bearing object before generating output.

- **Interfaces:** map logical names and physical interface names according to user input.
- **VLANs:** map parent interface and generated VLAN interface names consistently.
- **Aliases:** preserve valid names; sanitize or rename invalid/duplicate names and rewrite all references.
- **Gateways and gateway groups:** preserve names where safe, otherwise remap and rewrite references.
- **Certificates and CAs:** generate new target `refid` values and rewrite certificate references.
- **Firewall trackers:** generate unique target trackers and preserve associated NAT rule relationships.
- **Users and groups:** use target-safe identifiers; omit incompatible credential material.
- **Schedules:** preserve names and remap references.
- **NAT rules:** preserve ordering and associations with firewall rules.

A rule that references an object that could not be mapped must not be emitted with a dangling reference. The converter must disable the rule and add a warning, or block generation if the rule is essential to a safe import.

### 7.6 Secrets and sensitive values

The source configuration commonly contains:

- Local user password hashes.
- VPN pre-shared keys and TLS keys.
- Certificate private keys.
- SNMP community strings.
- LDAP and RADIUS bind credentials.
- Dynamic DNS credentials.
- API keys.
- SSH authorized keys.

Rules:

- Sensitive values may be preserved in the generated configuration only when required for the target feature and supported by the mapper.
- Sensitive values MUST NOT appear in the on-screen source summary or compatibility report.
- Sensitive values MUST NOT be written to logs, error messages, filenames, or analytics.
- The download warning MUST state that the generated file contains sensitive material.
- The application SHOULD provide a "mask sensitive data in preview" behavior that is always on for summaries and reports.

### 7.7 Compatibility report

The report is the main trust artifact. It must be useful without exposing secrets.

Required summary fields:

- Source version and target version.
- Source hostname and domain, shown with a warning that they may be sensitive.
- Interface mapping summary.
- Counts by section: converted, partial, skipped, blocked.
- Number of firewall rules converted, disabled, or omitted.
- Number of NAT rules converted or omitted.
- Number of DHCP reservations migrated.
- Number of users requiring a password reset.
- Detected packages and unsupported features.
- Certificate and private-key warning, if applicable.
- Overall readiness state: **Ready**, **Ready with warnings**, or **Blocked**.

Issue display requirements:

- Group by severity: blockers, warnings, information.
- Provide section name and a source path when useful.
- Provide a plain-language explanation and remediation step.
- Do not include full configuration values.
- Allow the user to filter by severity and section.
- Allow copying the report as text only through an explicit action.
- Announce report completion and blocker counts to assistive technology.

### 7.8 Output construction

- Build target XML explicitly from mapped fields; do not clone the source document and rename the root.
- Emit only target sections that are understood.
- Include a valid `<?xml version="1.0" encoding="UTF-8"?>` declaration.
- Include `<opnsense>` as the root element.
- Include the selected target version.
- Preserve source ordering where order has semantics.
- Escape text and attribute values correctly.
- Reject control characters that are invalid in XML 1.0.
- Validate well-formedness after serialization.
- Validate internal references after serialization.
- Do not include source-only markers, package data, logs, or revision history.
- Do not add comments containing source data.

### 7.9 Validation before download

The following must all pass:

1. Output parses as well-formed XML.
2. Root is `<opnsense>`.
3. Target version is present and allowed.
4. Every emitted reference resolves to an emitted object.
5. No known source-only top-level section is present.
6. No unresolved blocking issue exists.
7. A warning acknowledgment is recorded when warnings exist.
8. The output byte length is greater than a minimal valid document and below the configured output limit.

Validation of actual import behavior is performed in the test suite against a clean OPNsense VM; the browser cannot fully validate target semantics.

---

## 8. User Experience Specification

### 8.1 Layout

Single-page, step-based workflow:

1. **Open configuration**
2. **Review source and map interfaces**
3. **Convert**
4. **Review report**
5. **Download**

A persistent privacy ribbon appears above the workflow on every step:

> Processed locally in your browser. Nothing is uploaded or stored.

### 8.2 Open step

- Page title: "Convert a pfSense configuration to OPNsense."
- Subtitle: "Open your pfSense `config.xml`. It stays on this device."
- Large drop zone with keyboard-accessible **Select configuration** button.
- Supported-version note and 32 MiB limit.
- Short "How it works" panel: open, review, convert, download.
- No sample configuration that contains real secrets. Any demo file must be synthetic.
- If the user drops multiple files, accept only one and explain.

### 8.3 Source summary step

Display:

- Source version.
- Hostname and domain.
- Counts of interfaces, VLANs, firewall rules, NAT rules, aliases, DHCP reservations, users, and certificates.
- Detected packages and unsupported areas as chips or a list.
- A note that the file has not left the browser.
- **Clear** and **Continue to mapping** actions.

### 8.4 Interface mapping step

- Table columns: logical interface, source NIC, target NIC, notes.
- Target NIC field starts with the source value but requires explicit confirmation.
- Show warnings for duplicate target NIC assignments or invalid names.
- Show VLAN and dependent-interface relationships.
- Provide guidance: "Check target interface names in the OPNsense console. Restoring a configuration can change network access; use console access."
- **Back**, **Reconvert**, and **Continue** actions.

### 8.5 Conversion and report step

- Progress indicator with stages: validating, converting sections, checking references, building file.
- Cancel action during processing.
- On completion, show readiness state prominently.
- Blockers prevent download and explain what must be corrected.
- Warnings require an acknowledgment checkbox before download.
- Report filters and expandable issue details.
- Highlight the number of rules that were disabled or omitted.
- Download button label: "Download OPNsense config.xml".
- Download warning about secrets and the need to test on a non-production system.
- **Start over** action.

### 8.6 Error states

Errors must state what happened, that no data was sent anywhere, and what the user can do next.

Examples:

- "This file is not a pfSense configuration."
- "This XML is malformed and cannot be parsed safely."
- "This file is larger than the 32 MiB limit."
- "This source version is not validated. Review the warnings before continuing."
- "One or more interfaces have no confirmed target mapping."
- "The output could not be built. No file was created."

Technical details may be shown in an expandable local diagnostic area, but must never include secret values or raw configuration content.

### 8.7 Accessibility

- WCAG 2.2 AA.
- Full keyboard operation, including drag-and-drop alternative.
- Visible focus indicators.
- Screen-reader labels for file input, mapping fields, report filters, and download state.
- `aria-live` announcements for processing status, errors, and completion.
- No color-only status conveyance.
- Minimum 4.5:1 text contrast.
- Support 200% zoom and reflow at 320 CSS pixels.
- Respect `prefers-reduced-motion`.
- Do not use motion for essential status.

### 8.8 Responsive behavior

- Desktop: side-by-side summary cards and a wide mapping table.
- Tablet: stacked cards, scrollable table.
- Mobile: single-column layout, simplified progress indicator, large touch targets.
- The app must remain usable on small screens, though complex mapping tables may scroll horizontally.

---

## 9. Technical Architecture

### 9.1 High-level architecture

```text
Static host
  |  serves only HTML, CSS, JavaScript, manifest, icons
  v
Browser
  +-- UI shell (HTML/CSS/TypeScript)
  +-- App controller
  |     +-- file lifecycle
  |     +-- step state
  |     +-- download handling
  +-- Web Worker
        +-- safe XML parser
        +-- source validator
        +-- conversion registry
        +-- reference remapper
        +-- report builder
        +-- target serializer
```

There is no conversion server.

### 9.2 Recommended implementation

- TypeScript with a small, audited frontend stack.
- Static build output; no server-side rendering.
- Vanilla or framework-based UI is acceptable, but the runtime must not introduce network calls.
- Dedicated module worker for parsing and conversion.
- Bundled XML parser in the worker. Native `DOMParser` is not reliably available in workers, so do not depend on it there.
- No runtime dependency that loads code or data from a remote origin.
- Pin dependencies and commit the lockfile.
- Prefer zero or few runtime dependencies. Avoid libraries that resolve external entities or fetch schemas.
- Use `TextDecoder` for UTF-8 decoding.
- Use `Blob` and `URL.createObjectURL` for local download only.
- Use a `Map`-based reference registry and an explicit whitelist of mappers.

### 9.3 Suggested repository layout

```text
/
  index.html
  src/
    main.ts
    app/
      controller.ts
      state.ts
      download.ts
      privacy.ts
    ui/
      components/
      steps/
      styles/
    worker/
      worker.ts
      parse.ts
      validate.ts
      model.ts
      report.ts
      serialize.ts
      limits.ts
      mappings/
        system.ts
        interfaces.ts
        vlans.ts
        gateways.ts
        dhcp.ts
        dns.ts
        aliases.ts
        firewall.ts
        nat.ts
        certificates.ts
        users.ts
        vpn.ts
        misc.ts
    shared/
      types.ts
      constants.ts
  public/
    manifest.webmanifest
    icons/
    .htaccess
  tests/
    unit/
    fixtures/
    e2e/
  docs/
  tools/
    hosting-check/
  SPECIFICATION.md
```

### 9.4 Worker protocol

Suggested messages:

```ts
type WorkerRequest =
  | { type: "convert"; input: ArrayBuffer; options: ConversionOptions }
  | { type: "cancel" };

type WorkerResponse =
  | { type: "progress"; stage: string; percent: number }
  | { type: "result"; xml: Uint8Array; report: ConversionReport }
  | { type: "error"; code: string; message: string; issues: ConversionIssue[] };
```

- Transfer the input `ArrayBuffer` to the worker to avoid a duplicate main-thread copy where supported.
- Send progress messages that contain no source values.
- Terminate and recreate the worker on clear or hard cancellation.
- Never send the raw file or generated XML back to the main thread for anything other than the final download blob.

### 9.5 Shared Linux static hosting requirements

The production application MUST run on ordinary shared Linux hosting without an application server.

- Deploy as static files, typically to `public_html` or a subdirectory, using SFTP, FTP, or a control-panel file manager.
- The host MUST NOT need Node.js, PHP, Python, Ruby, a database, cron, Redis, or any background worker for the converter.
- Build the static output locally and upload only the runtime files. Do not build on the shared host.
- Use relative asset URLs so the application works at a domain root or in a subdirectory.
- Do not require SPA rewrites. The app is a single-page state flow, not a routed multi-page application.
- Support Apache 2.4 or LiteSpeed `.htaccess` for MIME types, caching, and security headers. If the host uses Nginx without `.htaccess`, document equivalent server configuration.
- HTTPS is required for the production deployment and for service-worker/offline support.
- No server-side functions or upload endpoints.
- No analytics injection or script injection by the host.
- No external CDN dependencies, remote fonts, or third-party runtime assets.
- No form action endpoints.
- Cache hashed assets immutably when hashing is used; serve `index.html` with revalidation.
- Serve the service worker with appropriate no-cache headers.
- If custom response headers are unavailable, use a meta CSP fallback and document the reduced assurance. The privacy guarantee still comes from the absence of network code and upload endpoints.
- The deployment MUST NOT include a PHP upload handler, conversion endpoint, database, or writable user-file directory.
- A temporary hosting-readiness diagnostic may be deployed separately to inspect host capabilities. It MUST have no file input, MUST NOT read configuration data, MUST use only same-origin requests, and MUST be deleted after use. Its relaxed CSP MUST NOT be merged into the production application.

Recommended headers:

```http
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'; worker-src 'self'; manifest-src 'self'
Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), serial=()
Referrer-Policy: no-referrer
X-Content-Type-Options: nosniff
Cross-Origin-Opener-Policy: same-origin
Cross-Origin-Resource-Policy: same-origin
```

CSP note: `frame-ancestors` and `form-action` cannot be fully enforced from a meta tag. Prefer response headers through `.htaccess` or the hosting control panel. If neither is available, use a meta CSP fallback and document the limitation.

A sample `.htaccess`, deployment steps, and a shared-hosting verification checklist are in [`docs/DEPLOYMENT-SHARED-HOSTING.md`](docs/DEPLOYMENT-SHARED-HOSTING.md).

---

## 10. Security Requirements

| ID | Requirement |
| --- | --- |
| SEC-01 | No configuration data may be transmitted over the network. |
| SEC-02 | Reject DTDs, external entities, and entity expansion payloads. |
| SEC-03 | Enforce size, depth, node-count, and text limits. |
| SEC-04 | Treat all configuration values as untrusted text; never render them with `innerHTML`. |
| SEC-05 | Sanitize download filenames and prevent path traversal. |
| SEC-06 | Revoke object URLs and terminate workers on clear. |
| SEC-07 | Do not use `eval`, `Function`, dynamic imports of remote code, or runtime script injection. |
| SEC-08 | Use a restrictive CSP and Permissions-Policy. |
| SEC-09 | Remove source maps or ensure they contain no configuration data. They may contain application code only. |
| SEC-10 | No secrets in URLs, report text, logs, error messages, or DOM attributes beyond the relevant input field. |
| SEC-11 | Validate and escape all XML output. |
| SEC-12 | Verify referential integrity before offering the download. |
| SEC-13 | Keep dependencies minimal and pinned; run dependency and license checks in CI. |
| SEC-14 | Build reproducibly and publish a checksum or signed release for the standalone build. |
| SEC-15 | Protect against clickjacking with `frame-ancestors 'none'` or `X-Frame-Options: DENY`. |
| SEC-16 | Do not accept configuration data through URL parameters, fragments, or storage. |

### 10.1 Threat model

| Threat | Mitigation |
| --- | --- |
| Malicious XML causes entity expansion or resource exhaustion | Reject DTD, limit size/depth/nodes/text, parse in a worker, enforce timeouts and cancellation. |
| Malicious values inject script into the UI | Render with text nodes, avoid HTML interpolation, strict CSP. |
| Uploaded filename escapes download directory | Generate a new sanitized filename; ignore source filename. |
| Dependency exfiltrates configuration | No network permission by CSP, dependency audit, vendored/pinned parser, no telemetry, code review. |
| Hosting provider serves modified JavaScript | CSP, SRI where applicable, reproducible builds, standalone offline build, self-hosting guidance. |
| Data persists unexpectedly | No storage APIs for user data; test storage after conversion; clear/terminate worker. |
| Browser extension reads page | Cannot fully mitigate; disclose limitation. |
| User shares generated file with secrets | Prominent warning and secure handling guidance. |
| Restore locks the administrator out | Interface mapping review, console-access warning, test on non-production system. |

---

## 11. Non-Functional Requirements

| ID | Requirement |
| --- | --- |
| NFR-01 | Initial load should be under 200 KiB compressed for the core app, excluding icons and optional offline assets. |
| NFR-02 | A 5 MiB configuration should convert in under 5 seconds on a typical modern desktop; a 32 MiB file should convert in under 20 seconds or fail gracefully. |
| NFR-03 | The main thread must not be blocked for more than 100 ms by parsing or conversion work. |
| NFR-04 | The app must function in the latest two major versions of Chrome, Edge, Firefox, and Safari. |
| NFR-05 | The app must work offline after the application shell has loaded. |
| NFR-06 | The app must meet WCAG 2.2 AA. |
| NFR-07 | The app must have no runtime network dependencies and no backend. |
| NFR-08 | The app must deploy as static files to ordinary shared Linux hosting (Apache or LiteSpeed) with no Node.js, PHP, database, or server-side application runtime. |
| NFR-09 | The app must provide a clear error rather than a silent failure for all handled error classes. |
| NFR-10 | The app must not degrade into uploading data if a feature is unavailable; unsupported APIs must disable the feature locally. |
| NFR-11 | The app must support keyboard-only use. |
| NFR-12 | The app must be usable at 320 CSS pixels wide and at 200% zoom. |
| NFR-13 | Memory use should remain below roughly 4x the input size plus the output and app overhead. |
| NFR-14 | The app must not require cookies, accounts, or third-party scripts. |
| NFR-15 | The standalone build should be a single HTML file that runs from local disk, with no network access required. |

---

## 12. Testing and Verification

### 12.1 Unit tests

- XML parsing and decoding.
- Rejection of malformed XML, wrong roots, DTDs, and entity payloads.
- Depth, node-count, and size limit enforcement.
- Each section mapper with representative fixtures.
- Interface mapping and VLAN parent remapping.
- Alias and certificate reference remapping.
- Firewall tracker generation and NAT association preservation.
- Secret masking in reports.
- XML serialization and escaping.
- Referential integrity validation.
- Warning acknowledgment and blocker behavior.
- Filename sanitization.

### 12.2 Fixture policy

- Use synthetic configuration fixtures created for the project.
- If real backups are used, sanitize them thoroughly before committing.
- Never commit real passwords, private keys, PSKs, public IP addresses, or customer identifiers.
- Include fixtures for:
  - Minimal WAN/LAN configuration.
  - Multiple OPT interfaces and VLANs.
  - DHCP reservations.
  - Aliases and firewall rules.
  - NAT port forwards and outbound NAT.
  - Certificates and a CA.
  - OpenVPN.
  - IPsec.
  - Local users and groups.
  - Unsupported packages.
  - Malformed and hostile XML.
  - A configuration with a version outside the validated range.

### 12.3 Golden tests

- Normalize generated XML with a canonical XML formatter.
- Compare against reviewed golden output for each fixture.
- Fail the build when a mapper changes golden output without an explicit fixture update.

### 12.4 Target import verification

For each validated target release:

1. Start a clean OPNsense VM or isolated test instance.
2. Restore the generated configuration.
3. Reboot if required.
4. Verify the config parses and the expected sections appear in the UI.
5. Verify interfaces, gateways, rules, NAT, DHCP, aliases, and certificates.
6. Record any target-side warnings or normalization.
7. Confirm no source-only sections remain.
8. Keep the test procedure and results in `docs/`.

The browser-side validator is not a substitute for target import testing.

### 12.5 Privacy and network tests

Automated end-to-end tests must:

- Load the app.
- Abort or record all network requests after the application shell is loaded.
- Verify that opening and converting a fixture produces zero network requests.
- Inspect `localStorage`, `sessionStorage`, IndexedDB, cookies, and CacheStorage.
- Verify that no configuration value, hostname, or generated XML is present in browser storage.
- Verify that the service worker cache contains only application assets.
- Verify that the downloaded Blob is generated locally and the object URL is revoked.
- Verify that the app works with network access disabled after load.
- Verify that the report contains no fixture secrets.

### 12.6 Security tests

- DOCTYPE and external entity payloads.
- Billion-laughs and quadratic blowup payloads.
- Over-deep and over-wide XML.
- Huge text nodes and oversized files.
- Script payloads in hostname, description, alias, and rule fields.
- Path traversal in source filenames.
- Invalid target interface names.
- Dangling references.
- Duplicate alias names.
- Duplicate target NIC assignments.
- Malformed certificates and keys.
- Unsupported target version.
- Worker cancellation during conversion.

### 12.7 Accessibility tests

- Automated axe checks.
- Keyboard-only end-to-end conversion.
- Screen-reader smoke test for file selection, mapping table, report, and download.
- 200% zoom and 320 px viewport checks.
- Reduced-motion mode.
- Color contrast verification.

### 12.8 Performance tests

- 1 MiB, 5 MiB, and 32 MiB synthetic inputs.
- Measure time to report and peak memory.
- Confirm the UI remains responsive.
- Confirm cancellation is honored promptly.

### 12.9 Quality gates

- Type checking passes.
- Linting passes.
- Unit and integration tests pass.
- End-to-end tests pass in supported browsers.
- No high or critical dependency vulnerabilities.
- No external runtime requests in the production build.
- Security headers verified on the deployed preview.
- Target import smoke test passes for the primary target release.
- Accessibility checks pass.

---

## 13. Deployment and Operations

### 13.1 Deployment model

- Static build deployed to ordinary shared Linux hosting, such as Apache or LiteSpeed with cPanel, Plesk, or equivalent management.
- Deploy by uploading the build output over SFTP, FTP, or the control-panel file manager.
- No server functions, containers, Node.js, PHP, Python, databases, cron jobs, or storage buckets are used for conversion.
- No environment variables containing secrets are needed by the client.
- The build is self-contained and cacheable.
- Use relative asset paths so the app works at a domain root or under a subdirectory.
- The host must serve the site over HTTPS, avoid script injection, and allow `.htaccess` header and MIME configuration or an equivalent.
- If response headers cannot be configured, use a meta CSP fallback and document the reduced assurance.
- Keep the application directory static: no upload endpoint, writable user-file directory, or conversion script.
- The optional hosting-check utility is a temporary deployment diagnostic, not part of the production app. Deploy it separately, never leave the PHP probe in public, and delete it when finished.

### 13.2 Release process

1. Update the supported version matrix and conversion changelog.
2. Run all quality gates, including network-isolation and no-persistence tests.
3. Generate the static build and standalone single-file build.
4. Verify relative paths, MIME types, headers, and absence of external requests.
5. Upload the build output to the shared host.
6. Verify the deployed subdirectory path and service-worker scope.
7. Publish checksums for release artifacts.
8. Keep previous release artifacts available for rollback.

### 13.3 Versioning

- The converter has its own semantic version.
- The UI displays the converter version and supported source/target versions.
- Conversion behavior changes that alter output require a version bump and release notes.
- The report records the converter version, source version, and target version.

### 13.4 Operations and monitoring

- No application telemetry.
- No remote error reporting.
- Monitor only static hosting availability and asset delivery, outside the client application.
- Do not add request logging that captures file data because no such requests exist.
- If hosting logs are retained, document retention and ensure they contain only standard static-asset request metadata.
- Provide a security contact and a process for reporting converter bugs.

### 13.5 Rollback

- Static hosting rollback to a previous known-good build.
- No user data migration or restore is required because none is stored.
- Document that generated configurations should be tested on non-production hardware.

---

## 14. Acceptance Criteria

The release is accepted when all of the following are true.

1. **Client-only conversion:** A user can open a pfSense fixture and download an OPNsense file with the browser offline after initial load, with zero network requests during processing.
2. **No server storage:** The deployed site has no upload endpoint or backend, and automated checks confirm that no configuration data appears in browser storage or network requests.
3. **No secrets in reports:** The source summary and compatibility report never display fixture passwords, private keys, PSKs, or SNMP communities.
4. **Input safety:** Malformed XML, wrong-root XML, DTD/entity payloads, oversized files, and over-deep XML are rejected with a clear error and no download.
5. **Mapping:** The user can map every detected logical interface to a target NIC, and the mapping is reflected consistently in the generated output.
6. **Core conversion:** The primary fixture produces an OPNsense 26.7 configuration that restores on a clean test instance and contains the expected system, interface, VLAN, gateway, DHCP, DNS, alias, firewall, NAT, certificate, and user sections.
7. **Reference integrity:** No generated rule, NAT entry, or certificate reference points to a missing target object.
8. **Transparency:** Unsupported packages, partial sections, omitted rules, and required credential resets are shown in the report.
9. **Safe gating:** Blockers prevent download; warnings require explicit acknowledgment.
10. **Output quality:** The download is well-formed XML with an `<opnsense>` root, a UTF-8 declaration, LF line endings, no BOM, and a sanitized filename.
11. **Session clearing:** **Start over** clears the mapping, report, generated XML, and worker; a reload does not restore any prior file.
12. **Accessibility:** Keyboard-only conversion is possible and the main flows pass WCAG 2.2 AA checks.
13. **Responsiveness:** The app is usable at 320 px width and 200% zoom.
14. **Browser support:** The flow passes in the latest two versions of Chrome, Edge, Firefox, and Safari.
15. **Performance:** A 5 MiB fixture completes within 5 seconds on the reference test machine and the UI remains responsive.
16. **Deployment:** The production preview serves with the required security headers and no external runtime dependencies.
17. **Shared Linux hosting:** The build deploys to an Apache/LiteSpeed shared host from a subdirectory, loads all assets with relative URLs, serves correct MIME types, and performs a conversion with no server-side runtime.
18. **Standalone build:** A single-file offline build runs from local storage and performs a conversion without a web server.
19. **Documentation:** The repository includes user instructions, supported-version notes, shared-hosting deployment steps, test procedures, privacy documentation, and a clear disclaimer.

---

## 15. Risks and Mitigations

| Risk | Impact | Mitigation |
| --- | --- | --- |
| pfSense and OPNsense schemas diverge more than expected | Broken or incomplete output | Maintain a versioned mapping matrix, target-import tests, conservative mappers, and explicit warnings. |
| Interface names differ on target hardware | Loss of connectivity after restore | Mandatory mapping step, duplicate detection, console-access warning. |
| Generated config locks the administrator out | Operational outage | Test on non-production hardware, preserve console access, document recovery steps. |
| Users assume perfect migration | Security or connectivity gaps | Clear readiness states, unsupported-feature report, disclaimer, review gate. |
| Secrets leak through UI or logs | Credential exposure | Secret masking, no console logging, no telemetry, report tests, download warning. |
| Malicious configuration file | Browser compromise or denial of service | Safe parser, DTD rejection, limits, worker isolation, CSP, timeout/cancel. |
| Supply-chain compromise | Data exfiltration | Minimal pinned dependencies, CSP `connect-src 'none'`, audit, reproducible builds, standalone artifact checksums. |
| Hosting provider injects scripts | Code integrity loss | Strict headers, verified static hosting, self-hosting guidance, offline build. |
| Browser memory retains file after clear | Residual local exposure | Terminate worker, null references, revoke URLs, document that OS/browser memory cannot be guaranteed. |
| Scope creep into package migration | Unreliable conversions | Keep packages explicitly out of scope and report them. |
| Version drift | Stale compatibility claims | Version the converter, test each target release, and show the supported matrix. |

---

## 16. Future Considerations

Not required for v1:

- Additional target versions and an automatic compatibility matrix.
- More complete OpenVPN and IPsec mapping.
- Guided post-import checklist.
- Comparison view between source and generated configuration.
- Local-only "diff" of generated config against a baseline.
- Support for additional source formats.
- Localized UI.
- A standalone desktop wrapper, if it preserves the same no-server guarantees.
- Optional, privacy-preserving, opt-in aggregate quality feedback that never includes configuration data.

Any future feature must preserve the core invariant: **configuration data never leaves the browser.**

---

## 17. Glossary

| Term | Meaning |
| --- | --- |
| pfSense | Open-source firewall distribution whose XML backup is the source input. |
| OPNsense | Firewall distribution whose XML configuration is the target output. |
| Configuration backup | The XML file exported from pfSense or OPNsense. |
| Client-side conversion | Processing performed entirely in the user's browser. |
| Static site | A site served as prebuilt HTML, CSS, JavaScript, and assets with no application backend. |
| Worker | A browser Web Worker used to keep parsing and conversion off the UI thread. |
| Compliance report | The local summary of converted, partial, omitted, and blocked configuration. |
| Blocker | An issue that prevents generation of a downloadable configuration. |
| Warning | A non-blocking issue that requires user acknowledgment before download. |
| Golden test | A test comparing generated output against a reviewed expected file. |

---

## 18. Disclaimer

This tool is not affiliated with or endorsed by Netgate or Deciso. pfSense and OPNsense are trademarks of their respective owners.

The generated configuration is a migration aid, not a guarantee. Firewall configuration affects security and connectivity. Users must review the compatibility report, test on non-production hardware, retain console access, and keep the original pfSense backup until the OPNsense installation is fully validated.

The downloaded file can contain passwords, private keys, pre-shared keys, and other secrets. It must be stored and transmitted securely.
