# UI Design

## pfSense to OPNsense Config Converter

| Field | Value |
| --- | --- |
| Status | Proposed design direction |
| Version | 1.0 |
| Date | 2026-12-12 |
| Prototype | [`ui-mockup.html`](ui-mockup.html) |
| Specification | [`../SPECIFICATION.md`](../SPECIFICATION.md) |

---

## 1. Design Intent

This is a utility for a high-stakes task. The interface should feel calm, precise, and transparent, not salesy. It should reassure the user about privacy without turning privacy into decoration, and it should make the limits of the conversion impossible to miss.

The design has four jobs:

1. **Establish trust immediately.** The first screen states, in plain language, that the configuration never leaves the browser.
2. **Make the workflow obvious.** The user always knows which step they are on and what happens next.
3. **Show compatibility honestly.** Warnings, omissions, and manual follow-up work are first-class content.
4. **Prevent an unsafe download.** Blockers stop the flow. Warnings require acknowledgment. Secrets are not displayed.

### Design principles

- **Local by default.** Privacy is shown through behavior and copy, not a badge alone.
- **Earn confidence through specifics.** Show source version, target version, counts, and exact warnings.
- **Never imply "upload."** Use **Open**, **Select**, and **Process**, never **Upload**.
- **Review before download.** The compatibility report is a destination, not a toast notification.
- **Quietly technical.** Dense information is acceptable when it is organized and scannable.
- **Safe failure.** Errors explain what happened, confirm that nothing was sent, and offer a next step.

### Prototype screens

Open configuration:

![Open configuration screen](ui-mockup-open.png)

Source review and interface mapping:

![Source review and interface mapping screen](ui-mockup-review.png)

Compatibility report and download gate:

![Compatibility report screen](ui-mockup-report.png)

Mobile layout:

![Mobile open screen](ui-mockup-mobile.png)

The screenshots were generated from the self-contained prototype at [`ui-mockup.html`](ui-mockup.html).

---

## 2. Visual Direction

### Concept: "The workbench"

The interface should feel like a clean network engineer's workbench: neutral surfaces, precise alignment, restrained color, and clear status indicators. A soft blue-gray canvas and deep teal primary color create a security-oriented tone without borrowing the branding of either firewall project.

Avoid:

- Cloud upload imagery.
- Padlock icons used as the only privacy signal.
- Large marketing illustrations.
- A generic "AI product" gradient aesthetic.
- Excessive animation.
- pfSense or OPNsense logos and trademarked marks.

### Personality

| Attribute | Expression |
| --- | --- |
| Trustworthy | Calm palette, explicit copy, predictable controls |
| Technical | Monospace for filenames and versions, dense summary tables |
| Transparent | Visible compatibility states, no hidden omissions |
| Approachable | Plain-language labels, helpful empty and error states |
| Focused | One primary action per step, minimal navigation |

---

## 3. Design System

### 3.1 Color tokens

Primary palette:

| Token | Light | Dark | Use |
| --- | --- | --- | --- |
| `--canvas` | `#f4f7fb` | `#07111f` | Page background |
| `--canvas-accent` | `#e9f1fa` | `#0b1a2c` | Gradient wash, secondary background |
| `--surface` | `#ffffff` | `#0f1b2d` | Cards and panels |
| `--surface-muted` | `#f7f9fc` | `#122238` | Table headers, inset panels |
| `--ink` | `#0f1b2d` | `#e8eef7` | Primary text |
| `--ink-muted` | `#5b6b82` | `#9fb0c7` | Secondary text |
| `--ink-subtle` | `#7a8aa0` | `#7f91a9` | Helper text |
| `--line` | `#dce5f1` | `#223148` | Default borders |
| `--line-strong` | `#c4d1e2` | `#334762` | Emphasized borders |
| `--primary` | `#0b6e69` | `#5ed6c9` | Primary actions, active state |
| `--primary-hover` | `#085c58` | `#7ee6db` | Primary hover |
| `--primary-soft` | `#e1f4f1` | `#0c302f` | Primary tint |
| `--link` | `#2563eb` | `#8bb4ff` | Text links |
| `--success` | `#147a4b` | `#66d99b` | Ready, success |
| `--success-soft` | `#e8f7ef` | `#0c2e21` | Success panels |
| `--warning` | `#925600` | `#f4c36a` | Warnings, caution |
| `--warning-soft` | `#fff5df` | `#33240b` | Warning panels |
| `--danger` | `#b3261e` | `#ff8f86` | Blockers, destructive actions |
| `--danger-soft` | `#fdecea` | `#351313` | Error panels |
| `--focus` | `#0b6e69` | `#7ee6db` | Focus ring |

Color rules:

- Teal is the only primary action color. Do not use green for primary buttons.
- Green communicates success or readiness, not "continue."
- Amber is for reviewable warnings. Red is reserved for blockers and destructive actions.
- Never use color alone to convey status. Pair it with an icon and text.
- Text contrast must meet WCAG 2.2 AA.

### 3.2 Typography

Use a local system font stack so the application makes no font requests.

```css
--font-sans: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont,
  "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
--font-mono: ui-monospace, SFMono-Regular, Menlo, Consolas,
  "Liberation Mono", monospace;
```

| Role | Size | Weight | Line height | Notes |
| --- | --- | --- | --- | --- |
| Display | 48 px | 650 | 1.05 | Landing headline only |
| H1 | 36 px | 650 | 1.15 | Screen headings |
| H2 | 24 px | 650 | 1.25 | Section headings |
| H3 | 18 px | 650 | 1.35 | Card headings |
| Body | 16 px | 400 | 1.6 | Default text |
| Body small | 14 px | 400 | 1.5 | Helper and metadata |
| Label | 13 px | 650 | 1.3 | Buttons, field labels |
| Caption | 12 px | 500 | 1.4 | Footnotes, status pills |
| Mono | 13 px | 400 | 1.5 | Filenames, versions, IDs |

- Use tabular numerals for counts and sizes.
- Avoid all-caps for long labels. Eyebrows may use 12 px uppercase with 0.08em tracking.
- Heading weight should not exceed 700.
- Limit body line length to roughly 70 characters.

### 3.3 Spacing, radius, and elevation

Base unit: 4 px.

| Token | Value |
| --- | --- |
| `--space-1` | 4 px |
| `--space-2` | 8 px |
| `--space-3` | 12 px |
| `--space-4` | 16 px |
| `--space-5` | 20 px |
| `--space-6` | 24 px |
| `--space-8` | 32 px |
| `--space-10` | 40 px |
| `--space-12` | 48 px |
| `--space-16` | 64 px |

| Radius | Value | Use |
| --- | --- | --- |
| Small | 8 px | Inputs, badges |
| Medium | 12 px | Buttons, tiles |
| Large | 16 px | Cards |
| XL | 24 px | Drop zone, feature panels |

Elevation:

```css
--shadow-sm: 0 1px 2px rgba(15, 27, 45, 0.06);
--shadow-md: 0 1px 2px rgba(15, 27, 45, 0.06),
             0 12px 32px -20px rgba(15, 27, 45, 0.28);
--shadow-lg: 0 2px 4px rgba(15, 27, 45, 0.06),
             0 28px 60px -28px rgba(15, 27, 45, 0.35);
```

Keep shadows subtle. Borders carry most of the separation.

### 3.4 Iconography

- Use inline SVG icons with a 1.75 px stroke and rounded caps.
- Use a single icon family, either custom or a bundled open-source set.
- Icons are decorative when paired with text and should be `aria-hidden="true"`.
- Status icons must have text labels.
- Do not use a cloud icon for file selection.
- Suggested icons: file, shield, lock, check, alert triangle, x-circle, sliders, download, refresh, sun/moon.

### 3.5 Brand mark

A simple abstract mark: two offset rounded rectangles connected by a short path, suggesting a configuration moving from one system to another. Render it inline so there is no image request.

Wordmark: **pfSense → OPNsense** with **Config Converter** on a second line at smaller weight. Do not reproduce either project's official logo.

---

## 4. Information Architecture

### 4.1 Step model

```text
Open configuration
      ↓
Review source + map interfaces
      ↓
Convert
      ↓
Review report + download
```

The progress stepper has four steps:

1. **Open**
2. **Map**
3. **Convert**
4. **Review & download**

The report and download share the final step. A completed download is shown as a success state within that step.

### 4.2 Page shell

```text
[ Prototype notice / production privacy ribbon ]
[ Header: brand · "Processed locally" pill · theme ]
[ Progress stepper ]
[ Screen content ]
[ Footer: privacy statement · spec · disclaimers ]
```

The shell should not compete with the task. Keep the header compact and make the step content the visual focus.

---

## 5. Screen Designs

### 5.1 Open configuration

**Purpose:** Establish trust, explain the tool, and start the local file selection.

**Layout**

- Two-column hero on desktop, single column on mobile.
- Left column: eyebrow, headline, supporting copy, three trust points.
- Right column: elevated "Open configuration" card containing the drop zone.
- Below the hero: a compact "What happens next" section and a compatibility note.

**Headline**

> A safer path from pfSense to OPNsense.

**Supporting copy**

> Open a pfSense `config.xml`, review what can be transferred, and download an OPNsense-ready backup. The file never leaves your browser.

**Trust points**

- **Stays local** - processed in this tab.
- **No account** - no sign-in or tracking.
- **Works offline** - after the page loads.

**Drop zone**

- Dashed border, 2 px, large 24 px radius.
- File icon.
- Primary text: "Drop your pfSense config.xml here."
- Secondary text: "or select a file from this device."
- Button: **Select configuration**.
- Supporting line: "XML only · 32 MiB max".
- A local-only note: "No upload. No server copy. No trace."

**Secondary action**

> Preview the prototype with sample data

This action exists only in the design prototype and must not appear in production.

**Below the fold**

A horizontal three-step explanation:

1. **Inspect** - source version, interfaces, rules, and unsupported features.
2. **Map** - confirm which target NICs match each source interface.
3. **Export** - download a full OPNsense `config.xml` after reviewing warnings.

A version strip shows the validated source and target baselines.

### 5.2 Review source and map interfaces

**Purpose:** Confirm the source was read correctly and resolve the highest-risk migration decision: interface names.

**Layout**

- Page heading and supporting copy.
- Source file bar: filename, size, "Read locally" badge, and **Change file**.
- Summary tiles: interfaces, VLANs, firewall rules, aliases, DHCP reservations, users.
- Two-column body: mapping table on the left, guidance sidebar on the right.
- Sticky action bar on mobile; inline actions on desktop.

**Source file bar**

```text
config.xml   284 KB   [Read locally]   [Change file]
```

Use a monospace filename. Never show a full local path.

**Summary tiles**

Each tile shows a count, label, and optional status note.

- Interfaces: 4
- VLANs: 3
- Firewall rules: 42
- Aliases: 12
- DHCP reservations: 18
- Unsupported packages: 2

**Interface mapping table**

| Logical | Source NIC | Target NIC | Status |
| --- | --- | --- | --- |
| WAN | `em0` | editable field | Mapped |
| LAN | `em1` | editable field | Mapped |
| OPT1 | `igb2.20` | editable field | Mapped |
| OPT2 | `igb3` | editable field | Mapped |

Behavior:

- The target field starts with the source value.
- The user must explicitly confirm each mapping.
- Duplicate target assignments produce an inline error and block conversion.
- Invalid names produce an inline error.
- VLAN parent relationships are explained in a note.
- Editing a target NIC immediately updates the dependency display.

**Guidance sidebar**

- Target version selector: OPNsense 26.7.0.
- Source version: pfSense CE 2.7.2, supported.
- Callout: "Keep console access. Restoring a config can change network connectivity."
- Link: "Where do I find target interface names?"

**Primary action:** **Convert configuration**.

### 5.3 Converting

**Purpose:** Show clear progress without implying remote work.

**Layout**

- Centered card, max width 640 px.
- Animated progress bar and spinner.
- Stage list with completed, active, and pending states.
- Cancel action.

**Stages**

1. Validate source
2. Map interfaces
3. Convert sections
4. Check references
5. Build XML

**Copy**

> Converting locally. Nothing is being uploaded.

**Behavior**

- Progress is determinate where possible; otherwise use an indeterminate bar.
- The cancel button remains available.
- Do not show individual configuration values.
- Do not show a fake percentage if the work is not measurable. Use stage-based progress instead.

### 5.4 Report and download

**Purpose:** Explain exactly what happened and gate the download safely.

**Readiness banner**

Three possible states:

- **Ready** - green, no warnings.
- **Ready with warnings** - amber, requires acknowledgment.
- **Blocked** - red, no download until blockers are resolved.

Example:

> **Ready with warnings**
> The file can be imported, but 7 items need review.

**Summary metrics**

- 42 firewall rules converted
- 3 rules disabled
- 12 aliases migrated
- 18 DHCP reservations migrated
- 4 users require password reset

**Report filters**

`All` · `Warnings 7` · `Information 4` · `Blockers 0`

**Issue card anatomy**

- Severity icon and label.
- Section name.
- Plain-language description.
- Impact statement.
- Remediation guidance.
- Optional count badge.

Example issues:

- **Packages not migrated** - pfBlockerNG and Suricata were detected. Package data is not transferred. Reinstall and configure them on OPNsense.
- **User credentials were not migrated** - 4 local users need a password reset. Passwords and API keys are intentionally excluded.
- **3 firewall rules were disabled** - Rules referencing unsupported traffic-shaping queues were disabled to avoid broken references.
- **OpenVPN requires review** - 1 server and 3 clients were mapped. Test tunnels and certificates after import.
- **The generated file contains secrets** - 2 certificate private keys and 1 pre-shared key are included.

**Download panel**

- Filename in monospace.
- File size.
- Target version.
- Sensitive-file warning.
- Acknowledgment checkbox: "I reviewed the warnings and understand this file contains sensitive material."
- Primary button: **Download OPNsense config.xml**.
- Secondary action: **Start over**.
- Link: **View source summary**.

The download button is disabled until required acknowledgments are complete.

### 5.5 Download complete

**Purpose:** Confirm the local download and direct the user toward a safe import.

**Content**

- Large success check.
- Heading: "Configuration generated."
- Copy: "Your OPNsense configuration was created locally. Nothing was sent to a server."
- Download metadata: filename, target version, time.
- Primary action: **Download again**.
- Secondary action: **Start over**.

**Next steps**

1. Back up the current OPNsense configuration.
2. Restore the generated file through **System → Configuration → Backups**.
3. Keep console access available in case interface mapping needs correction.
4. Validate interfaces, rules, NAT, VPNs, and certificates before production use.

A warning reminds the user that the file contains secrets and should be stored securely.

### 5.6 Blocked state

Use when conversion cannot produce a safe file.

- Red readiness banner.
- Clear explanation of the blocker.
- Link to the affected section or mapping row.
- No download button.
- Primary action: **Review issue**.
- Secondary action: **Start over**.

Examples:

- Unresolved interface mapping.
- Malformed XML.
- Unsupported source root.
- Output reference validation failure.

### 5.7 Error state

Use for file read, parse, or unexpected application errors.

- Error panel with a plain-language title.
- Confirmation that no data was sent anywhere.
- Actionable next step.
- Expandable **Technical details** area with no secrets and no raw configuration content.
- Primary action: **Try another file**.
- Secondary action: **Clear**.

---

## 6. Components

### 6.1 Privacy pill

A compact pill in the header:

```text
[lock] Processed locally
```

- Uses a lock icon plus text.
- Clicking opens a short privacy explanation popover.
- The popover repeats the no-upload, no-analytics, no-storage guarantees.
- Do not rely on the pill alone; include privacy copy near the file input.

### 6.2 Stepper

- Four steps with number or checkmark.
- Completed: teal fill, check icon.
- Current: teal outline, strong label.
- Upcoming: neutral outline, muted label.
- Connector lines use subtle borders.
- On mobile, show compact labels or a single "Step 2 of 4: Map interfaces" line.
- Use `aria-current="step"`.

### 6.3 Drop zone

States:

- Default: dashed neutral border.
- Hover: teal border, faint teal background.
- Dragging: stronger teal border, icon motion disabled under reduced motion.
- Invalid: red border and error message.
- Selected: file chip replaces the prompt, with **Change** and **Clear** actions.

The entire drop zone is clickable, but a real button remains available for keyboard and screen-reader users.

### 6.4 Summary tile

- Count in large tabular numerals.
- Label in small caps or sentence case.
- Optional status line.
- Neutral card background.
- Do not color the whole tile unless it represents a problem.

### 6.5 Mapping row

Desktop: table row with logical name, source NIC, target input, and status badge.
Mobile: stacked card with labeled fields.

Validation:

- Inline error under the input.
- Error summary at the top of the table for screen readers.
- Duplicate assignment highlighted on both rows.
- Conversion disabled while invalid.

### 6.6 Status badge

Variants:

- Neutral
- Mapped
- Supported
- Partial
- Not migrated
- Warning
- Blocked
- Success

Each badge includes text. Never use a colored dot by itself.

### 6.7 Issue card

- Left accent border by severity.
- Icon and severity label.
- Title and section.
- Body text.
- Optional remediation block.
- Optional count.

The card should remain readable when printed or copied as text.

### 6.8 Callout

Use for guidance that affects safety or connectivity.

Variants:

- Information: blue-gray.
- Caution: amber.
- Danger: red.
- Local-processing note: teal.

Keep callouts short. Do not stack more than two in one view.

### 6.9 Download panel

- Sticky on desktop within the report view.
- Stacks after the report on mobile.
- Contains filename, size, target version, secret warning, acknowledgment, and primary action.
- The disabled state explains what is missing.

### 6.10 Buttons

- Primary: teal fill, white text.
- Secondary: surface background, border, ink text.
- Ghost: text-only for low-priority actions.
- Danger: red text or fill only for destructive actions.
- All buttons have a minimum 44 px target height.
- Loading buttons preserve width and show a spinner with an accessible label.

---

## 7. Responsive Behavior

### Breakpoints

| Name | Width | Behavior |
| --- | --- | --- |
| Mobile | 0-639 px | Single column, stacked cards, sticky actions |
| Tablet | 640-1023 px | Two-column summary, scrollable tables, stacked sidebar |
| Desktop | 1024-1279 px | Full two-column hero and report layout |
| Wide | 1280 px+ | Max content width 1200 px |

### Mobile rules

- Hero becomes a single column with the drop zone first or immediately after the headline.
- The mapping table becomes stacked cards with visible field labels.
- The report download panel moves below the issue list but remains easy to reach.
- The stepper compresses to a step count and current label.
- No horizontal page scrolling.
- Target controls remain at least 44 px tall.

### Desktop rules

- Maximum content width: 1200 px.
- Hero columns: approximately 1.05fr / 0.95fr.
- Report columns: approximately 1.6fr / 0.8fr.
- Use whitespace, not nested cards, for grouping.

---

## 8. Accessibility

The UI targets WCAG 2.2 AA.

- Full keyboard access, including drag-and-drop alternatives.
- Visible 2 px focus ring with a 2 px offset.
- File input has a visible label and accepts keyboard activation.
- Mapping table has proper headers and an accessible name.
- Validation errors are linked to their inputs with `aria-describedby`.
- Error summaries receive focus after a failed action.
- Status changes use `aria-live="polite"`; blockers use `aria-live="assertive"` sparingly.
- The stepper exposes the current step with `aria-current="step"`.
- The report filter uses a tablist or grouped toggle buttons with correct semantics.
- The acknowledgment checkbox has a clear label and does not rely on color.
- The download button's disabled reason is available as text.
- Icon-only buttons have accessible names.
- All text meets 4.5:1 contrast; large text meets 3:1.
- Respect `prefers-reduced-motion`.
- Support 200% zoom and 320 px reflow.
- Do not use placeholder text as the only label.

---

## 9. Motion

Motion is used only to confirm state changes.

- Screen transitions: 160-220 ms fade and 8 px vertical shift.
- Drop zone drag state: border and background transition, 120 ms.
- Progress bar: smooth width transition; indeterminate animation disabled under reduced motion.
- Success check: one subtle scale-in, disabled under reduced motion.
- No parallax, bouncing, or continuous decorative animation.

---

## 10. Content and Microcopy

### Voice

- Direct, calm, and specific.
- Prefer "Open" over "Upload."
- Explain what will happen before it happens.
- State limitations without alarmism.
- Never claim "fully automatic" or "lossless."

### Preferred terms

| Use | Avoid |
| --- | --- |
| Open configuration | Upload backup |
| Processed locally | Cloud conversion |
| Compatibility report | Results |
| Target NIC | Destination interface |
| Not migrated | Failed |
| Needs review | Warning |
| Generated file | Output artifact |
| Start over | Reset everything |

### Sensitive-data copy

> The generated file can contain passwords, private keys, pre-shared keys, and SNMP community strings. Store and transfer it securely.

### Empty state

> No configuration selected.
> Open a pfSense `config.xml` to begin. The file stays on this device.

### Error state

> We could not read this file.
> It was not sent anywhere. Check that it is a valid pfSense XML backup and try again.

---

## 11. Security in the Interface

- Never render configuration values with `innerHTML`.
- Mask secrets in previews and reports.
- Do not show a full local file path.
- Do not put configuration data in URLs, titles, or filenames beyond the sanitized download name.
- Do not copy the generated configuration to the clipboard.
- Copying the report is an explicit action and must exclude secrets.
- Do not display source file content in error dialogs.
- Keep the privacy statement visible near the file input and in the footer.
- The download warning must be visible before the action, not only after it.

---

## 12. Prototype Notes

The interactive prototype at [`ui-mockup.html`](ui-mockup.html) demonstrates:

- The open/select screen.
- Source review and interface mapping.
- The local conversion progress state.
- The warnings report and download gate.
- The download-complete state.
- Light and dark themes.
- Responsive layouts.

Prototype limitations:

- It uses synthetic demo data.
- It does not parse or convert a real file.
- The download action simulates completion and does not create a configuration file.
- The prototype notice is not part of the production UI.

### Implementation handoff

- Build the production UI from the design tokens, not from hard-coded prototype values.
- Keep icons inline or bundled; no icon CDN.
- Use system fonts or bundled fonts only.
- Keep all application assets local.
- Implement the file input, mapping validation, report, and download states as real application state, not static markup.
- Preserve the privacy gate at download.
- Test the UI with a network blocker enabled after initial load.
- Ensure the production build works under shared Linux hosting, including deployment in a subdirectory. Use relative asset paths and do not assume a domain-root install.
- Validate the layout with the host's Apache/LiteSpeed `.htaccess` configuration applied; see [DEPLOYMENT-SHARED-HOSTING.md](DEPLOYMENT-SHARED-HOSTING.md).

---

## 13. Open Design Questions

These do not block the current direction:

1. Should the product have a distinct name, or remain descriptive?
2. Should the landing page show a compact compatibility matrix before file selection?
3. Should advanced users be able to edit raw target XML in a review pane? If yes, it must be clearly marked as advanced and must not weaken validation.
4. Should the report support exporting a local JSON summary in addition to text?
5. Should the interface include a local-only "diff" between source and generated sections?
6. Should the offline build be the primary download for privacy-focused users?
