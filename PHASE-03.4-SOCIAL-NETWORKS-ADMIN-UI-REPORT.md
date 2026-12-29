# PHASE 03.4 — SOCIAL NETWORKS ADMIN UI LAYOUT REFINEMENT REPORT

**Project:** Khaghani Shop — WordPress Classic Theme (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`)
**Scope:** Targeted layout, card structure, and responsive RTL refinement for the Social Networks settings section in the WordPress Theme Admin Panel (`تنظیمات قالب → اطلاعات تماس`).
**Status:** Source implementation complete; static verification passed; live WordPress and browser visual verification pending live environment.

---

## 1. Root Cause of the Layout Problem

Direct inspection of `inc/theme-options/admin.php`, `inc/theme-options/sections/header-1.php`, `inc/theme-options/sections/hero.php`, and `assets/css/admin-settings.css` confirmed the primary layout bug plus three compounding structural issues:

1. **Primary Root Cause — Fixed-layout `form-table` first-column trap (`assets/css/admin-settings.css:124–125` and `255–260`):**
   - In `admin-settings.css`, `.kh-settings .form-table` uses `table-layout: fixed;` with `.form-table th { width: 174px; }`.
   - The Social Networks repeater was previously registered as a `<tr>` (`kh-settings__social-row`) inside that same 2-column `form-table` below 9 standard contact rows.
   - Setting `display: block; width: 100%;` on `.kh-settings__social-row > th` and `> td` left the parent `<tr>` as `display: table-row` inside a fixed-layout 2-column table. Browsers consequently placed the blockified `<th>` and `<td>` inside **Column 1 (`174px` wide)**, leaving the entire Column 2 (~750px+ of `.kh-settings__content`) completely empty.
   - Inside that `174px` column, the 2-column `.kh-social-item__grid` compressed every input to ~`70px`, wrapped labels onto multiple lines, and caused `.kh-social-item__icon-bar` (`minmax(180px, 220px)`) to overflow and misalign controls.
   - *(Note: `.kh-settings__brand-row` in the Home tab did not exhibit this compression because it is the sole `<tr>` inside its `form-table`, so it had no preceding `174px` `<th>` row establishing a narrow first column.)*

2. **Compounding Issues Identified:**
   - **Icon preview separation:** The icon preview appeared only in the card header (`38×38px`) and not inside the icon configuration area.
   - **WordPress admin form control width/height inheritance:** Core `.wp-core-ui select` imposes `max-width: 25rem` (`400px`) and shorter default heights than the custom theme inputs unless explicitly normalized inside the Social Networks section.
   - **No intermediate breakpoint for the icon bar:** On medium admin viewports (`<= 1080px`), keeping icon preview, source dropdown, and media buttons on a single horizontal row compressed action buttons and filenames.

---

## 2. Files Inspected

- `inc/theme-options/admin.php`
- `inc/theme-options/sections/header-1.php`
- `inc/theme-options/sections/hero.php`
- `assets/css/admin-settings.css`
- `assets/js/admin-social-networks.js`

---

## 3. Files Modified

Only Social Networks admin UI files were modified. Frontend Contact Us templates/CSS, WhatsApp icon markup, Header/Footer, `inc/social-networks.php`, `inc/content-admin.php`, `khaghani_sanitize_options()`, and all other Theme Settings tabs were left completely unchanged.

| File | Summary of Changes |
| :--- | :--- |
| `inc/theme-options/admin.php` | Rendered `khaghani_render_contact_social_section()` directly below the Contact panel's `</tbody></table>` inside the exact same `<form method="post" action="options.php">` so the section spans 100% of `.kh-settings__content` while submitting identically to `khaghani_options`. |
| `inc/theme-options/sections/header-1.php` | Removed `add_settings_field('khaghani_header_1_social_networks', ...)` from `form-table`; added `khaghani_render_contact_social_section()` wrapper with section heading and description; structured each card (`<article class="kh-social-item">`) with clear Card Header (`.kh-social-item__identity` + `.kh-social-item__head-actions`), 2-column `.kh-social-item__grid` fields, and dedicated `.kh-social-item__icon-section` with its own live preview box. |
| `assets/js/admin-social-networks.js` | Updated preview helpers (`updateRowSvgPreviews`, `updateRowImagePreviews`) to synchronize **all** `[data-social-preview]` containers in a card (both Card Header and Icon Configuration) on built-in selection, SVG upload, Media Library selection, and icon clear; toggled `.is-disabled` on the card when the enabled checkbox changes. |
| `assets/css/admin-settings.css` | Removed the broken `.kh-settings__social-row` table-cell rule (leaving `.kh-settings__brand-row` untouched); added spacious, scoped, responsive RTL styling for `.kh-social-section`, `.kh-social-manager`, `.kh-social-item`, `.kh-social-field`, and `.kh-social-item__icon-section`. |
| `PHASE-03.4-SOCIAL-NETWORKS-ADMIN-UI-REPORT.md` | Created this implementation report. |

---

## 4. Layout Changes

1. **Full-Width Section Integration:**
   - Moving `.kh-social-section` directly below the Contact `form-table` eliminates the `174px` table-column trap completely. The heading, description, social network cards, and `+ افزودن شبکه اجتماعی` button now use the full available `.kh-settings__content` width (~`976px` inside the `1260px` settings shell) with consistent RTL alignment and zero wasted horizontal space.
2. **Structured Social Network Card (`.kh-social-item`):**
   - **Card Header (`.kh-social-item__head`):** Uses flex layout separating identity (`40×40px` icon preview + title) on the start edge from actions (bordered enable/disable checkbox pill, `↑`/`↓` reorder buttons, and `حذف` delete button) on the end edge. Disabled cards display a subtle muted state (`.is-disabled`) that restores full opacity on focus.
   - **Card Fields (`.kh-social-item__grid`):** Balanced 2-column CSS Grid (`repeat(2, minmax(0, 1fr))`, `gap: 14px 16px`) for Name, Profile URL (`dir="ltr"`), Optional Description, and Optional CTA text. Every field uses `.kh-social-field` (`min-width: 0`) with clear `.kh-social-field__label` typography and normalized `40px` full-width inputs/selects (`max-width: 100%` overriding WordPress `.wp-core-ui select`).
   - **Dedicated Icon Configuration (`.kh-social-item__icon-section`):** Visually separated white sub-panel with section title (`تنظیمات آیکون`), dedicated `48×48px` live icon preview box (`.kh-social-item__preview--large`), Icon Source selector (`builtin` / `svg` / `media`), and active source controls (built-in select, AJAX SVG upload button + clear button + filename, or WordPress Media Library picker + clear button + filename), plus an accessible `role="status"` feedback banner.

---

## 5. Responsive Behavior

All grid containers and inputs enforce `min-width: 0; max-width: 100%;` with zero fixed widths that could trigger horizontal scrolling:

- **Wide Screens (`> 1080px`):**
  - Full-width cards with 2-column field grid (`gap: 14px 16px`).
  - Icon Configuration uses a 3-column aligned bar: `76px` Preview + `minmax(190px, 240px)` Source selector + `minmax(0, 1fr)` active controls.
- **Medium Screens (`<= 1080px`):**
  - Card padding and grid gaps tighten cleanly (`16px` / `12px`).
  - Icon Configuration shifts to a 2-row grid (`68px` Preview + `minmax(0, 1fr)` Source selector on row 1; active source controls spanning full row 2 `grid-column: 1 / -1`) so dropdowns, upload/media buttons, and filenames never collide or compress.
- **Narrow Screens (`<= 782px`):**
  - Card fields collapse to a single column (`minmax(0, 1fr)`).
  - Card header wraps cleanly with action controls spanning full width (`justify-content: space-between`).
  - Icon Configuration stacks into a clean single-column vertical flow.
- **Very Narrow Screens (`<= 520px`):**
  - Card header actions stack cleanly and the `+ افزودن شبکه اجتماعی` button expands to `width: 100%` for comfortable touch access.

---

## 6. Functional Regression Test Results (Static Verification)

Executed via `node --check` and Node static analysis scripts against the final modified files:

| Check | Scope | Result |
| :--- | :--- | :--- |
| JavaScript syntax (`node --check`) | `assets/js/admin-social-networks.js` | **PASS** — Exit code 0. |
| PHP lexical balance & PHP 7.4 compatibility | `inc/theme-options/admin.php`, `inc/theme-options/sections/header-1.php` | **PASS** — `ABSPATH` guards present; 0 delimiter/string/comment errors; 0 PHP 8.0+ constructs. |
| Form-table decoupling & Settings API continuity | `admin.php`, `header-1.php` | **PASS** — `khaghani_header_1_social_networks` removed from `form-table`; `khaghani_render_contact_social_section()` called inside the `khaghani_settings` `<form>`; hidden `khaghani_options[header_1][social_networks_managed]` input and identical `khaghani_options[header_1][social_networks][{i}][...]` field names preserved. |
| DOM / JS selector contract regression check | `header-1.php` ↔ `admin-social-networks.js` | **PASS** — All interactive hooks (`data-social-add`, `data-social-remove`, `data-social-move`, `data-social-upload-svg`, `data-social-svg-file`, `data-social-pick-media`, `data-social-clear-icon`, `data-social-preview` ×2 per card) verified matching; dual-preview sync and `.is-disabled` state verified. |
| CSS syntax, scoping & variable audit | `assets/css/admin-settings.css` | **PASS** — Balanced `{}` and `()`; 0 undefined CSS custom properties; `.kh-settings__social-row` removed; `.kh-settings__brand-row` and all other admin sections preserved untouched; responsive media queries at `1080px`, `782px`, and `520px` verified. |

---

## 7. Browser Verification Status

- **Live Browser Testing: NOT PERFORMED.**
- Checked environment binaries (`which php chromium chromium-browser google-chrome firefox playwright`): neither a PHP/WordPress runtime nor a headless/desktop browser engine is installed in this container.
- All findings and checks in Section 6 are **static source verifications**; live visual confirmation must be performed inside a real WordPress Admin environment (`wp-admin/admin.php?page=khaghani-settings&section=contact`).

---

## 8. Remaining Limitations

- Visual rendering, Persian font metrics (`Vazirmatn`), WordPress Core admin stylesheet interactions (`forms.css` / `common-rtl.min.css`), and live viewport resizing across desktop, tablet, and mobile must be verified in a real WordPress installation.
- Interactive end-to-end verification of adding, editing, reordering, toggling, deleting, AJAX SVG upload, Media Library selection, and saving `khaghani_options` requires a running WordPress Admin session.
