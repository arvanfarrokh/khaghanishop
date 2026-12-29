# PHASE 03 — Centralized Telephone Menu Engineering Report

- **Theme:** Khaghani Shop (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`, Persian RTL)
- **Phase Scope:** Centralized WordPress Navigation Menu selection for multiple labeled telephone numbers, strict `tel:` validation, reusable component architecture, Footer & Contact Us integration, and backward-compatible JSON export/import.
- **Reference Audits:** `/PHASE-01-PROJECT-TECHNICAL-AUDIT.md` (not modified), `/PHASE-02-BLOG-IMPLEMENTATION-REPORT.md` (not modified)

---

## 1. Initial Architecture Findings

Direct inspection of the live theme source code confirmed the following baseline architecture:

- **Options & Contact Storage (`/inc/contact.php`, `/inc/theme-options/admin.php`, `/inc/theme-options/sections/header-1.php`):**
  - Theme settings persist under a single WordPress option `khaghani_options` with sub-keys `header_1`, `hero`, and `search`, registered via WordPress Settings API (`register_setting('khaghani_settings', 'khaghani_options', ['sanitize_callback' => 'khaghani_sanitize_options'])`).
  - `khaghani_contact_defaults()` defined 8 string fields (`phone`, `address`, `map_url`, `locations`, `email`, `hours`, `instagram_url`, `whatsapp_url`). Only a single scalar `phone` existed.
  - Access control for the settings page enforces `current_user_can('manage_options')` (`admin.php:9,68`).
- **Export / Import Constraint (`/inc/content-admin.php:88-124`):**
  - `khaghani_content_export()` exported `'contact' => array_intersect_key((array)($options['header_1'] ?? []), khaghani_contact_defaults())`.
  - `khaghani_content_import()` strictly enforced `is_string($value)` on every field inside `shared`, `contact`, `search`, and `brands` (`line 110`). Adding a non-string key directly into `khaghani_contact_defaults()` would have broken JSON import validation.
- **Navigation Menu Registration (`/inc/setup.php:15-18`):**
  - The theme registers `'primary'` (`منوی اصلی هدر`) and `'footer'` (`منوی فوتر`). Per requirements, the centralized telephone menu is selected from **any** WordPress menu created under Appearance → Menus via `wp_get_nav_menus()`, leaving existing registered menu locations untouched.
- **Existing Phone Consumers:**
  - Footer (`/template-parts/footer/footer-1.php:80-83,156`): hardcoded a single `<li>` phone link in Col 2 and a mobile `.kh-quick-call` button from `$contact['phone']`.
  - Contact Us (`/templates/page-contact.php:10-12,47-65,104-116,180-183`): rendered the single `$contact['phone']` across Hero CTA, Hero `.contact-direct`, `.contact-method-call` card, and Final CTA.
  - Header (`/template-parts/header/header-1.php:3-5,45-50`) and Product Single (`/template-parts/components/product-single/product-single.php:3-5`): use legacy single `$contact['phone']` and remain fully backward-compatible without modification.
- **Admin Settings Stylesheet (`/assets/css/admin-settings.css:24,128`):**
  - Styled `input` and `textarea` controls inside `.kh-settings`, but did not include `<select>` controls.

---

## 2. Files Inspected

- `/inc/contact.php`
- `/inc/theme-options/admin.php`
- `/inc/theme-options/sections/header-1.php`
- `/inc/content-admin.php`
- `/inc/content-fields.php`
- `/inc/setup.php`
- `/template-parts/components/` (directory structure)
- `/template-parts/footer/footer-1.php`
- `/template-parts/header/header-1.php`
- `/templates/page-contact.php`
- `/assets/css/admin-settings.css`
- `/assets/css/main.css`
- `/assets/css/contact.css`
- `/assets/css/variables.css`
- `/PHASE-01-PROJECT-TECHNICAL-AUDIT.md`

---

## 3. Files Created or Modified

| File Path | Action | Purpose |
| --- | --- | --- |
| `/template-parts/components/phone-list.php` | **Created** | Reusable, RTL-safe, strictly validated & escaped telephone list component supporting `default`, `footer`, and `contact` presentation contexts |
| `/inc/contact.php` | Modified | Added `khaghani_sanitize_phone_menu_id()`, `khaghani_get_phone_menu_id()`, `khaghani_resolve_imported_phone_menu()`, `khaghani_parse_tel_url()`, `khaghani_get_telephone_menu_items()`, and `khaghani_get_primary_phone()`; preserved `khaghani_contact_defaults()` and included sanitized `phone_menu` in `khaghani_get_contact_info()` |
| `/inc/theme-options/admin.php` | Modified | Persisted and sanitized `header_1['phone_menu']` via `khaghani_sanitize_phone_menu_id()` in `khaghani_sanitize_options()` |
| `/inc/theme-options/sections/header-1.php` | Modified | Added `khaghani_header_1_phone_menu` settings dropdown populated via `wp_get_nav_menus(['orderby' => 'name'])`, admin guidance linking to `nav-menus.php`, and live empty/invalid-menu warning notice |
| `/inc/content-admin.php` | Modified | Updated `khaghani_content_export()` and `khaghani_content_import()` to safely export/import `phone_menu` + `phone_menu_slug` while keeping existing exported JSON files 100% compatible |
| `/template-parts/footer/footer-1.php` | Modified | Integrated `template-parts/components/phone-list.php` (`context => 'footer'`) into Footer Col 2 using `khaghani_get_telephone_menu_items(true)` with zero duplicate phone output; added fallback support to `.kh-quick-call` |
| `/templates/page-contact.php` | Modified | Integrated the exact same shared data source (`khaghani_get_telephone_menu_items(true)`) and `template-parts/components/phone-list.php` (`context => 'contact'`) into the Contact Us methods grid; avoided nested `<a>` tags and redundant hero `.contact-direct` duplication when multiple phones are displayed |
| `/assets/css/admin-settings.css` | Modified | Added `select` styling consistent with `.kh-settings` inputs and textareas |
| `/assets/css/main.css` | Modified | Added `.kh-phone-list`, `.kh-phone-list--footer`, `.footer-contact-phones`, and `prefers-reduced-motion` styles using existing `variables.css` tokens |
| `/assets/css/contact.css` | Modified | Added `.contact-method-call--list` and `.kh-phone-list--contact` styles using existing `contact.css` and `variables.css` tokens |
| `/PHASE-03-TELEPHONE-MENU-IMPLEMENTATION-REPORT.md` | **Created** | Phase 03 implementation and QA report |

*Scope verification: Zero Blog, SEO, About Us, Header, WooCommerce, or previous phase report files were modified. Zero unauthorized frameworks or preview files were introduced.*

---

## 4. Implementation Details

### A. Data Retrieval & Validation Layer (`/inc/contact.php`)
- **`khaghani_sanitize_phone_menu_id($menu_id)`:** Casts to non-negative integer via `absint()` and verifies the term exists as a real WordPress navigation menu (`wp_get_nav_menu_object($id)` returning a `WP_Term` with taxonomy `'nav_menu'`). Deleted or invalid IDs resolve safely to `0`.
- **`khaghani_get_phone_menu_id()`:** Reads `khaghani_options['header_1']['phone_menu']` and passes it through `khaghani_sanitize_phone_menu_id()`, ensuring deleted menus never break templates.
- **`khaghani_parse_tel_url($raw_url)`:** Validates raw menu URLs strictly as `tel:` URIs, normalizes Persian (`۰–۹`) and Arabic-Indic (`٠–٩`) digits for the `href` dial target while preserving clean formatted display text, and rejects all invalid schemes or malformed values.
- **`khaghani_get_telephone_menu_items($include_fallback = true)`:**
  - Queries items from the selected menu via `wp_get_nav_menu_items($menu_id, ['update_post_term_cache' => false])`.
  - Filters to published items with valid `tel:` URLs.
  - Strips HTML from item titles; if an item's title contains only digits matching the dial number (no letters), omits the redundant label so the number is not rendered twice.
  - Deduplicates identical `(lowercase label, dial number)` entries.
  - When no valid menu items exist (unselected, deleted, empty, or all invalid items) and `$include_fallback` is `true`, falls back to the legacy `$contact['phone']` setting (validated via `khaghani_parse_tel_url()`).
- **`khaghani_get_primary_phone()`:** Returns the first validated entry from `khaghani_get_telephone_menu_items(true)` (centralized menu first, legacy fallback second).

### B. Theme Settings UI (`/inc/theme-options/sections/header-1.php`, `/inc/theme-options/admin.php`, `/assets/css/admin-settings.css`)
- Registered `khaghani_header_1_phone_menu` directly inside the existing `اطلاعات تماس` (`khaghani_header_1`) settings section.
- Dropdown populated natively with `wp_get_nav_menus(['orderby' => 'name'])`, defaulting to `0` (`— انتخاب نشده (استفاده از شماره تلفن پیش‌فرض) —`).
- Includes an inline link to Appearance → Menus (`admin_url('nav-menus.php')`) and displays an informative warning when a menu is selected but contains zero valid `tel:` links (explaining that the default phone fallback is active).
- Styled `<select>` inside `/assets/css/admin-settings.css` to match the existing RTL admin settings form controls.

### C. Reusable Presentation Component (`/template-parts/components/phone-list.php`)
- Accepts `$args['items']` (or fetches automatically via `khaghani_get_telephone_menu_items($fallback)`), `$args['context']` (`default`, `footer`, `contact`), `$args['aria_label']`, and `$args['class']`.
- Filters and validates all entries **before** outputting `<ul>`, preventing empty list markup.
- Outputs semantic `<ul class="kh-phone-list ..."><li class="kh-phone-list__item"><a class="kh-phone-list__link" href="tel:..."><span class="kh-phone-list__label">...</span><bdi class="kh-phone-list__number" dir="ltr">...</bdi></a></li></ul>`.
- Applies `.kh-phone-list--single` when rendering a single unlabeled fallback phone for seamless visual continuity.

### D. Footer & Contact Us Integration
- **Footer (`/template-parts/footer/footer-1.php`, `/assets/css/main.css`):** Replaced the single hardcoded phone `<li>` in Col 2 with `.footer-contact-phones` rendering `template-parts/components/phone-list.php` (`context => 'footer'`). Preserves Footer layout, grid, colors, and responsive behavior without duplicating legacy `$contact['phone']`. Mobile `.kh-quick-call` retains legacy `$contact['phone']` first and gracefully falls back to `$phone_items[0]` if legacy `phone` is blank.
- **Contact Us (`/templates/page-contact.php`, `/assets/css/contact.css`):** Resolves `$phone_items = khaghani_get_telephone_menu_items(true)` once at top of template. Renders all labeled clickable numbers inside `<div class="contact-method-card contact-method-call contact-method-call--list" id="contact-phones">` via `template-parts/components/phone-list.php` (`context => 'contact'`), avoiding invalid nested `<a>` tags. Hero CTA and Final CTA buttons dial `$primary_phone['href']`, and the Hero `.contact-direct` strip renders only when `count($phone_items) === 1` so multiple phone numbers are not inconsistently duplicated in the Hero.

---

## 5. Security and Validation Decisions

1. **Strict `tel:` Scheme Allowlist (`khaghani_parse_tel_url()`):**
   - Rejects control characters (`[\x00-\x1F\x7F]`).
   - Requires strict leading `^tel:(.+)$` match AND `strtolower(wp_parse_url($raw, PHP_URL_SCHEME)) === 'tel'`.
   - Rejects `javascript:`, `data:`, `http:`, `https:`, `mailto:`, `vbscript:`, relative paths, and fragments.
   - After normalizing Persian/Arabic digits, permits only `/^\+?[\d\s().-]+$/` (rejecting HTML tags, query strings, semicolons, letters, or misplaced `+` signs).
   - Enforces between 3 and 20 digits after stripping visual formatting.
   - Sanitizes output href via `esc_url_raw('tel:' . $dial, ['tel'])` at retrieval and `esc_url($item['href'], ['tel'])` again directly at template output (defense-in-depth).
2. **Menu ID Integrity & Capability Checks:**
   - Selected `phone_menu` is cast with `absint()` and verified against `wp_get_nav_menu_object()` (`WP_Term` with `'nav_menu'` taxonomy) on both save (`khaghani_sanitize_options()`) and read (`khaghani_get_phone_menu_id()`).
   - Existing `manage_options` capability checks and WordPress Settings API nonces (`settings_fields('khaghani_settings')`) protect saving; `admin_post_khaghani_import_content` enforces `manage_options` + `check_admin_referer('khaghani_import_content')`.
3. **Contextual Output Escaping:**
   - Menu labels are stripped of HTML via `wp_strip_all_tags()` and escaped with `esc_html()` (and `esc_attr()` inside `aria-label`).
   - Phone numbers are sanitized with `sanitize_text_field()` and escaped with `esc_html()` inside `<bdi dir="ltr">`.
   - All `tel:` URLs are escaped with `esc_url(..., ['tel'])` directly at output.
   - Option values and HTML classes are escaped with `esc_attr()` and `sanitize_html_class()`.
4. **JSON Import Hardening (`inc/content-admin.php`):**
   - Rejects negative integers, arrays, objects, booleans, and non-digit strings for `contact.phone_menu`.

---

## 6. Backward-Compatibility Measures

- **Existing Legacy `phone` Setting Preserved:** `khaghani_options['header_1']['phone']` is untouched, remains editable in Theme Settings, continues powering Header `.call-btn`, mobile `.kh-quick-call`, and Product Single consultation links, and serves as the automatic fallback for Footer and Contact Us whenever no valid centralized telephone menu is selected.
- **No Data Migration Required:** Existing database records without `header_1['phone_menu']` cleanly default to `0` in `khaghani_get_contact_info()`.
- **Export/Import Backward Compatibility (`/inc/content-admin.php`):**
  - `khaghani_contact_defaults()` remains strictly the 8 original string fields.
  - `khaghani_content_export()` exports `contact['phone_menu']` (stringified term ID, or `''`) and `contact['phone_menu_slug']` (menu slug, or `''`).
  - `khaghani_content_import()` accepts existing JSON files that omit `phone_menu` / `phone_menu_slug` (resolving cleanly to `0`), accepts both digit-string and non-negative integer `phone_menu` values, restores exact same-site menu IDs when ID + slug match, resolves cross-site menus by slug via `khaghani_resolve_imported_phone_menu()`, and safely falls back to `0` if the referenced menu does not exist on the destination site.

---

## 7. Quality Assurance Results

*Status Legend: **Verified** = executed directly and observed; **Static Verified** = verified via static code analysis/scripted checks without PHP/WP runtime; **Not Tested** = could not be executed in this container; **Deferred** = outside current phase scope.*

| # | QA Scenario / Check | Status | Method & Evidence |
| --- | --- | --- | --- |
| 1 | Telephone menu selector registered in existing theme settings using `wp_get_nav_menus()` | **Static Verified** | Confirmed in `/inc/theme-options/sections/header-1.php:13-20,30-54` and `/inc/theme-options/admin.php:52`. |
| 2 | Selected menu ID sanitized as integer and persisted via Settings API | **Static Verified** | Confirmed `khaghani_sanitize_phone_menu_id()` (`absint()` + `wp_get_nav_menu_object()`) wired into `khaghani_sanitize_options()`. Runtime persistence: **Not Tested**. |
| 3 | Multiple labeled telephone numbers rendered via reusable component | **Static Verified** | Confirmed loop in `/template-parts/components/phone-list.php` and `/inc/contact.php:111-155`. Visual rendering: **Not Tested**. |
| 4 | Only valid `tel:` links accepted; invalid schemes (`javascript:`, `data:`, `http:`, `https:`, `mailto:`, malformed values) rejected | **Static Verified** | Mirror-tested `khaghani_parse_tel_url()` regex/normalization logic across 17 valid & malicious test vectors via `node -e` (17/17 PASS); defense-in-depth `esc_url(..., ['tel'])` verified in `phone-list.php`, `footer-1.php`, and `page-contact.php`. |
| 5 | Empty menu, deleted menu, and invalid-links-only menu handled safely with legacy fallback | **Static Verified** | `khaghani_get_phone_menu_id()` returns `0` for deleted menus; `khaghani_get_telephone_menu_items(true)` falls back to legacy `$contact['phone']`; `phone-list.php` returns early without rendering empty `<ul>` if no valid items exist. Runtime test: **Not Tested**. |
| 6 | Footer and Contact Us share one data source and one reusable component without duplicating phone numbers | **Static Verified** | Both `/template-parts/footer/footer-1.php` and `/templates/page-contact.php` call `khaghani_get_telephone_menu_items(true)` and `get_template_part('template-parts/components/phone-list', ...)`. Legacy single phone is suppressed when a valid menu is active; Contact Us `.contact-direct` suppressed when `count($phone_items) > 1`. |
| 7 | Export/import supports `phone_menu` safely and keeps legacy JSON exports compatible | **Static Verified** | Verified `khaghani_content_export()`, `khaghani_content_import()`, and `khaghani_resolve_imported_phone_menu()` handle absent keys, digit strings, non-negative ints, same-site IDs, cross-site slugs, and missing menus safely. Runtime round-trip: **Not Tested**. |
| 8 | Contextual output escaping & `ABSPATH` guards | **Verified (Static Audit)** | Audited every `echo`/`printf` across all 7 modified/created PHP files via `node -e`; all outputs use `esc_html`, `esc_attr`, `esc_url(..., ['tel'])`, or `esc_textarea`; all 7 PHP files include `defined('ABSPATH') \|\| exit;`. |
| 9 | PHP lexical balance, PHP 7.4 compatibility, & symbol resolution | **Verified (Static Audit)** | Character-level PHP tokenizer (`node -e`) passed 0 errors across all 7 PHP files; 0 PHP 8.0+ constructs detected; 208 `khaghani_*` definitions indexed with 0 undefined calls. |
| 10 | CSS syntax & design-token validation | **Verified (Static Audit)** | Checked `admin-settings.css`, `main.css`, and `contact.css` via `node -e`: 0 unbalanced `{}`/`()`, 0 undefined `var(--...)` references. |
| 11 | Scope & no-forbidden-files integrity | **Verified** | Confirmed 0 unauthorized framework/build/preview files and 0 changes to unrelated Blog, SEO, About Us, Header, or WooCommerce files. |
| 12 | `php -l` / `phpcs` / WordPress runtime / browser RTL visual check | **Not Tested** | Environment has no PHP interpreter (`php: not found`), no WPCS, no WordPress/MySQL runtime, and no browser. |

---

## 8. Tests Not Performed and Their Reasons

1. **PHP CLI Syntax Check (`php -l`):** Not performed because `php` is not installed in the execution container (`php: not found`).
2. **WordPress Coding Standards (`phpcs`):** Not performed because `phpcs` / WPCS is not installed in the container.
3. **Live WordPress Admin & Frontend Runtime Tests:** Not performed because there is no WordPress/MySQL runtime in the container. Requires testing in a live WordPress environment:
   - Selecting and saving a menu in `تنظیمات قالب → اطلاعات تماس`.
   - Adding valid `tel:` links and invalid links (`https://`, `javascript:`) in `نمایش → فهرست‌ها` and verifying only valid `tel:` links appear in Footer and Contact Us.
   - Deleting or emptying the selected menu and verifying automatic fallback to the legacy `phone` setting.
   - Exporting JSON, importing an old JSON (without `phone_menu`), and importing a new JSON (same site and destination site with matching slug).
4. **Browser Visual, RTL & Responsive Verification:** Not performed because no browser rendering engine is available (and per the project's no-preview policy). Requires checking Desktop, Tablet, and Mobile (`360px`–`1280px+`) RTL layouts in Footer and Contact Us.
5. **Git Diff / Commit Check:** Not performed because `.git` is not initialized in the workspace container (`fatal: not a git repository`). No commit or push was executed.

---

## 9. Remaining Limitations

1. **Live WordPress & Browser Verification Pending:** All runtime persistence, menu deletion/empty edge cases, JSON transfer round-trips, and RTL visual alignment across breakpoints must be verified in a real PHP 7.4+ / WordPress installation.
2. **Header `.call-btn` Scope:** Per Phase 03 requirements, the centralized multi-number telephone menu renders in **Footer** and **Contact Us**, while the compact single-button Header `.call-btn` and Product Single consultation link continue using the scalar legacy `phone` setting. If desired in a future phase, Header `.call-btn` could also fall back to `khaghani_get_primary_phone()` when legacy `phone` is empty.
3. **Contact Us Full Redesign Out of Scope:** Only the centralized telephone list integration and its targeted CSS were added to `/templates/page-contact.php` and `/assets/css/contact.css`; broader About Us / Contact Us redesign tasks remain deferred to their dedicated phase.
