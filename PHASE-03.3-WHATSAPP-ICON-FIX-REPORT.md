# PHASE 03.3 — WHATSAPP ICON PRECISION FIX & EXTENSIBLE SOCIAL NETWORKS REPORT

**Project:** Khaghani Shop — WordPress Classic Theme (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`)
**Scope:**
1. Precision fix of the WhatsApp icon on the Contact Us page (without altering any other approved Contact Us icons).
2. Extensible Social Networks Management in native WordPress Theme Settings (built-in icons, sanitized custom SVG uploads, WordPress Media Library images, reordering, visibility toggles, and backward-compatible Contact Us integration).

**Status:** Source implementation complete; static syntax, integrity, and security checks passed; live WordPress PHP runtime, SVG upload runtime, and browser visual verification pending live WordPress environment.

---

## Part 1 — WhatsApp Icon Precision Fix

### 1.1 Root Cause Identified
Inspection of `inc/contact.php:208` and `assets/css/contact.css:5` revealed three geometry and styling causes behind the distorted WhatsApp icon:

1. **Double-walled stroke collapse on the handset:** The interior handset path was drawn as a closed perimeter ~1.8–2.2 units wide inside a `24×24` viewBox and rendered with `fill="none" stroke="currentColor" stroke-width="1.85"`. At `20px–22px` display sizes, the strokes on opposite sides of the narrow receiver collided, turning the handset into a thick, unclear blob.
2. **Off-center bubble and pinched tail:** The previous path (`M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21Z`) shifted the circle center awkwardly toward the upper-right and created a steep, narrow tail rather than WhatsApp's balanced circular speech bubble and characteristic lower-left notch.
3. **Forced outline inheritance:** `.contact-page .contact-icon` forced `fill: none; stroke: currentColor; stroke-width: 1.85;` onto `.contact-icon--whatsapp` without a scoped brand-mark override.

### 1.2 Exact Changes Made
- **`inc/contact.php` (`khaghani_contact_icon()`):**
  - Updated **only** the `'whatsapp'` entry to the official `24×24` WhatsApp open-ring brand mark:
    - Outer circular speech bubble ring with crisp lower-left tail (`fill-rule="evenodd" clip-rule="evenodd"`, ~`1.67` unit ring thickness that visually harmonizes with the `1.85px` outline icons across the page).
    - Distinct, solid curved telephone handset centered cleanly inside the open bubble.
  - Emits `<svg class="contact-icon contact-icon--whatsapp" width="24" height="24" viewBox="0 0 24 24" fill="currentColor" stroke="none" aria-hidden="true" focusable="false">…</svg>`.
  - Verified byte-for-byte that all other 8 previously approved Contact Us icons (`phone`, `instagram`, `location`, `email`, `clock`, `arrow-left`, `shield-check`, `help-circle`) remain completely unchanged.
- **`assets/css/contact.css`:**
  - Added a targeted exception scoped solely to `.contact-page .contact-icon--whatsapp { fill: currentColor; stroke: none; }` so generic `.contact-icon` outline rules cannot distort WhatsApp.
  - Preserved existing green brand color token (`color: var(--success-green)`), icon container dimensions (`52×52` desktop, `49×49` tablet, `44×44` mobile), and card layout.

---

## Part 2 — Extensible Social Networks Management

### 2.1 Architecture
- **Modular PHP module:** Created `inc/social-networks.php` and loaded it from `functions.php` right after `inc/contact.php`.
- **Native WordPress Option Storage (no new database tables):**
  - Stored inside the existing `khaghani_options['header_1']` structure under:
    - `social_networks` (ordered list of up to 30 sanitized network entries).
    - `social_networks_managed` (`1` once explicitly saved via Theme Settings).
  - Each network entry stores: `id`, `label`, `description`, `cta`, `url`, `icon_type` (`builtin` | `svg` | `media`), `icon_key`, `icon_id` (WordPress attachment ID), and `enabled` (boolean).
- **Built-in icon registry (`khaghani_social_builtin_icons()`):**
  - Delegates `whatsapp` and `instagram` directly to `khaghani_contact_icon()` (single source of truth; approved icons untouched).
  - Adds built-in `24×24` outline SVG icons for `telegram`, `linkedin`, `youtube`, `x`, `aparat`, `messenger` (Bale / Eitaa / Rubika), and `globe`.

### 2.2 Admin UI Functionality
- **Settings location:** Integrated into the existing **Theme Settings → اطلاعات تماس (Contact)** panel (`inc/theme-options/sections/header-1.php`), styled consistently in `assets/css/admin-settings.css`, and controlled by vanilla JavaScript in `assets/js/admin-social-networks.js`.
- **Capabilities per entry:**
  - Social network name/label, profile URL (`http`/`https`), optional short card description, optional card CTA label.
  - Icon source selector: Built-in theme icon (with live preview), Custom SVG upload (AJAX with server-side sanitization & live preview), or WordPress Media Library image picker.
  - Enable / disable visibility toggle (`فعال در صفحه تماس`).
  - Add new entry (`<template>` cloning), edit inline, remove entry, and reorder entries (`↑` / `↓` buttons that re-index submitted array order cleanly).
- **Asset loading (`inc/theme-options/admin.php`):**
  - Enqueues `wp_enqueue_media()` and `assets/js/admin-social-networks.js` strictly on `toplevel_page_khaghani-settings`.

### 2.3 SVG Upload & Sanitization Approach
- **No global unrestricted SVG uploads:** WordPress `upload_mimes` is **not** modified globally. SVG upload is permitted only through the authenticated admin AJAX action `wp_ajax_khaghani_upload_social_svg`, where a temporary `upload_mimes` filter is added inside a `try / finally` block exclusively around `wp_upload_bits()` and removed immediately afterward.
- **Authorization & request validation:**
  - Requires both `current_user_can('manage_options')` and `current_user_can('upload_files')`.
  - Verifies CSRF nonce via `check_ajax_referer('khaghani_social_admin', 'nonce')`.
  - Validates `UPLOAD_ERR_OK`, `is_uploaded_file()`, `.svg` extension, UTF-8 encoding, no NUL bytes, and file size (`20` bytes to `128 KB`).
- **DOMDocument Allowlist Sanitizer (`khaghani_sanitize_svg_markup()`):**
  - Pre-parse hard rejection of `<!DOCTYPE`, `<!ENTITY`, and `<?xml-stylesheet` (blocking XXE and XML entity expansion across PHP 7.4–8.x).
  - Parses XML with `DOMDocument` using `LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING` (`resolveExternals = false`, `substituteEntities = false`; plus `libxml_disable_entity_loader(true)` guarded by `PHP_VERSION_ID < 80000` for PHP 7.4 compatibility).
  - Rejects non-`<svg>` roots, non-SVG namespaces (e.g. embedded XHTML), and any element outside the strict primitive allowlist (`svg`, `g`, `path`, `circle`, `ellipse`, `rect`, `line`, `polyline`, `polygon`, `defs`, `clipPath`, `title`, `desc`) — rejecting `<script>`, `<foreignObject>`, `<style>`, `<iframe>`, `<object>`, `<embed>`, `<use>`, `<image>`, `<a>`, `<animate*>`, `<set>`, `<handler>`, etc.
  - Checks both full `nodeName` and `localName` on all attributes to reject `on*` event handlers, `href`, `xlink:href`, `src`, `style`, `action`, and `formaction`.
  - Rejects attribute values containing `javascript:`, `vbscript:`, `data:`, `expression(`, `@import`, `http://`, `https://`, `//`, or any `url(...)` except strictly local `clip-path="url(#localId)"`.
  - Requires a valid `viewBox` (or positive numeric `width`/`height` to derive one) and at least one drawable shape; strips comments and processing instructions; re-serializes only the newly built safe DOM tree with `aria-hidden="true"` and `focusable="false"`.
- **Defense-in-depth on frontend render (`khaghani_render_sanitized_svg_attachment()`):**
  - Never renders raw file contents directly. Verifies attachment post type and `image/svg+xml` MIME type, enforces strict uploads-directory path confinement (`realpath()` + `DIRECTORY_SEPARATOR`), enforces the `128 KB` size cap, re-runs `khaghani_sanitize_svg_markup()`, and assigns a per-render unique prefix to internal `clipPath` IDs.

### 2.4 WordPress Media Library Integration
- Opens native `wp.media` modal (`library: { type: 'image' }`, `multiple: false`).
- Persists only the integer WordPress attachment ID (`icon_id`), never a hardcoded image URL.
- On render (`khaghani_render_social_icon()`):
  - Validates attachment existence and MIME type (`image/*`).
  - If an SVG attachment is selected, routes it through `khaghani_render_sanitized_svg_attachment()`.
  - If a raster image is selected, renders via `wp_get_attachment_image($id, 'thumbnail', false, ['class' => 'contact-social-image', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async'])`.
  - If an attachment is deleted or invalid, gracefully falls back to the built-in icon so no broken image renders.
- Added minimal scoped CSS in `assets/css/contact.css` (`.contact-social-svg`, `.contact-social-image`: `22×22px` desktop, `20×20px` at `<= 380px`, `object-fit: contain` for raster icons).

### 2.5 Frontend Integration & Accessibility (`templates/page-contact.php`)
- Replaced hardcoded WhatsApp/Instagram blocks with a loop over `khaghani_get_social_networks(true)`.
- Preserves the exact `.contact-method-card` structure, `.contact-method-whatsapp` and `.contact-method-instagram` modifier classes, existing card typography, responsive grid, and approved `arrow-left` icon.
- Each external card link includes `target="_blank" rel="noopener noreferrer"`, visible Persian label/description/CTA text, `aria-hidden="true"` on decorative icons/wrappers, and `<span class="screen-reader-text"> (در زبانه جدید باز می‌شود)</span>` for screen-reader clarity.

### 2.6 Backward Compatibility & Export/Import
- **Existing settings preserved:** Legacy `header_1['instagram_url']` (used by `footer-1.php`) and `header_1['whatsapp_url']` fields and saved values are never deleted or overwritten.
- **Zero-migration fallback:** Installations that have not yet saved `social_networks` automatically build WhatsApp and Instagram cards from existing `whatsapp_url` and `instagram_url` plus existing `khaghani_copy('contact', ...)` strings on both frontend and admin.
- **Partial update safety:** `khaghani_sanitize_options()` preserves previously saved `social_networks` if an update payload omits the social fields.
- **JSON Export/Import (`inc/content-admin.php`):**
  - `khaghani_content_export()` exports `contact.social_networks` and `contact.social_networks_managed` when managed.
  - `khaghani_content_import()` accepts both legacy v1 exports (without `social_networks`) and updated v1 exports (strictly validating array/scalar structure and re-sanitizing all URLs, strings, and attachment IDs through `khaghani_sanitize_options()`).

---

## 3. Files Changed & Created

| File | Action | Purpose |
| :--- | :--- | :--- |
| `inc/contact.php` | Modified | Replaced only `khaghani_contact_icon('whatsapp')` with official `24×24` brand mark SVG; all other 8 icons untouched. |
| `assets/css/contact.css` | Modified | Added `.contact-icon--whatsapp` fill/stroke exception and scoped `.contact-social-svg` / `.contact-social-image` sizing. |
| `inc/social-networks.php` | Created | Modular social networks registry, DOMDocument SVG sanitizer, scoped AJAX SVG upload endpoint, Media Library/SVG renderer, and backward-compatible data helpers. |
| `functions.php` | Modified | Loaded `inc/social-networks.php` right after `inc/contact.php`. |
| `inc/theme-options/sections/header-1.php` | Modified | Added the extensible Social Networks repeater field in the Contact settings tab while preserving legacy Instagram and WhatsApp fields. |
| `inc/theme-options/admin.php` | Modified | Added sanitization/preservation for `social_networks`, enqueued `wp_enqueue_media()` and `admin-social-networks.js`, and localized admin AJAX config and built-in icon previews. |
| `inc/content-admin.php` | Modified | Added backward-compatible export/import validation and transfer support for `contact.social_networks`. |
| `assets/js/admin-social-networks.js` | Created | Vanilla JS admin controller for add/edit/remove/reorder, built-in `DOMParser` previews, AJAX SVG uploads, and `wp.media` selection. |
| `assets/css/admin-settings.css` | Modified | Added RTL admin panel styling for `.kh-social-manager` and `.kh-social-item`. |
| `templates/page-contact.php` | Modified | Rendered enabled social networks dynamically through the existing Contact Us method card markup. |
| `PHASE-03.3-WHATSAPP-ICON-FIX-REPORT.md` | Created | Phase 03.3 engineering report. |

---

## 4. Verification & QA Results

### 4.1 Static Checks Executed (Passed)
Executed via `node --check` and Node static analysis scripts against final saved files:

| Check | Scope | Result |
| :--- | :--- | :--- |
| JS syntax check (`node --check`) | `assets/js/admin-social-networks.js` | **PASS** — Exit code 0. |
| PHP lexical delimiter/string/comment balance | `functions.php`, `inc/contact.php`, `inc/social-networks.php`, `inc/theme-options/admin.php`, `inc/theme-options/sections/header-1.php`, `inc/content-admin.php`, `templates/page-contact.php` | **PASS** — `ABSPATH` guards present; 0 unbalanced delimiters, strings, or comments across all 7 PHP files. |
| PHP 7.4 compatibility scan | All 7 modified/created PHP files | **PASS** — 0 PHP 8.0+ constructs detected. |
| Approved icons regression check | `inc/contact.php` | **PASS** — All 8 previously approved icons (`phone`, `instagram`, `location`, `email`, `clock`, `arrow-left`, `shield-check`, `help-circle`) verified byte-for-byte unchanged. |
| WhatsApp SVG geometry & attributes check | `inc/contact.php`, `assets/css/contact.css` | **PASS** — `viewBox="0 0 24 24"`, `fill-rule="evenodd"`, `fill="currentColor"`, `stroke="none"`, `aria-hidden="true"`, `focusable="false"`, and scoped `.contact-icon--whatsapp` rule verified. |
| CSS syntax & design token check | `assets/css/contact.css`, `assets/css/admin-settings.css` | **PASS** — Balanced `{}` and `()`; 0 undefined `var(--...)` references. |
| Security static scan | `inc/social-networks.php`, `assets/js/admin-social-networks.js` | **PASS** — No global `upload_mimes` filter, capability + nonce checks present, `realpath()` uploads confinement present, `LIBXML_NONET` + `DOCTYPE|ENTITY` rejection present, zero `innerHTML`/`outerHTML`/`document.write` in admin JS (`DOMParser` used for SVG previews). |
| Unauthorized file check | Theme root | **PASS** — 0 framework/build/preview files created. |

### 4.2 Tests Not Performed (Environment Limitations)
Because this container lacks a PHP binary (`php: not found`), WordPress/MySQL runtime, and browser rendering engine, the following were **not** executed and must be verified in a real WordPress environment:

- **`php -l`** CLI syntax linting across PHP 7.4 / 8.x.
- **Runtime SVG penetration / fuzz testing** against `khaghani_sanitize_svg_markup()` and `wp_ajax_khaghani_upload_social_svg` with live PHP `DOMDocument` (including malicious payloads: `<script>`, `<foreignObject>`, `onload=`, `xlink:href`, XXE `<!ENTITY>`, oversized files, and clean Figma/Illustrator exports).
- **Live WordPress Admin UI testing** of adding, editing, reordering, toggling, uploading SVGs, picking Media Library images, saving `khaghani_options`, and JSON export/import round-trips.
- **Browser visual verification** of the fixed WhatsApp icon and dynamic social cards (built-in SVG, uploaded SVG, and raster image) across desktop, tablet, mobile (`<= 380px`), and RTL layouts.
