# PHASE 04 — Integration & Regression QA Report

- **Theme:** Khaghani Shop (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`, Persian RTL)
- **Phase Scope:** Cross-phase integration review, regression QA, security audit, performance/maintainability audit, and targeted defect remediation across Phases 01, 02, 03, 03.2, 03.3, and 03.4.
- **Prior Reports Reviewed:**
  - `/PHASE-02-BLOG-IMPLEMENTATION-REPORT.md`
  - `/PHASE-03-TELEPHONE-MENU-IMPLEMENTATION-REPORT.md`
  - `/PHASE-03.2-CONTACT-ICON-REFINEMENT-REPORT.md`
  - `/PHASE-03.3-WHATSAPP-ICON-FIX-REPORT.md`
  - `/PHASE-03.4-SOCIAL-NETWORKS-ADMIN-UI-REPORT.md`

---

## 1. Environment & Tooling Inventory

| Tool / Runtime | Availability in Execution Environment | Impact on Verification |
| --- | --- | --- |
| `node` (`/usr/local/bin/node`) | **Available** | Used for `node --check` on all 14 JS files and automated static analysis across all 88 PHP and 24 CSS files. |
| `git` (`/usr/bin/git`) | **Installed, no `.git` repo** | `git status` returned `fatal: not a git repository`; file footprint audited directly against the filesystem. |
| `php` (`php -l`) | **Not installed** | Native PHP syntax lint could not be executed; replaced by static character-level PHP lexical analysis (`STATIC VERIFIED`), with `php -l` marked `NOT TESTED`. |
| `phpcs` / `phpcbf` / `phpstan` | **Not installed** | Automated WPCS and static PHP type analysis marked `NOT TESTED`. |
| WordPress + WooCommerce + SEO Plugins + MySQL | **Not available** | Live rendering, DB persistence, AJAX upload execution, and plugin coexistence marked `NOT TESTED`. |
| Real Browser / Headless Browser | **Not available** (No-Preview Policy) | Visual, RTL layout, responsive, keyboard, and screen-reader runtime checks marked `NOT TESTED`. |

**Repository Hygiene Check (`PASS`):** Zero unauthorized framework, build-system, or preview artifacts (`package.json`, `tsconfig.json`, `vite.config.*`, `index.html`, `src/`, `*.ts`, `*.tsx`, `*.jsx`) exist anywhere in the workspace.

---

## 2. Confirmed Defects Found & Fixed

Only four confirmed integration, security, and performance defects were identified and fixed with minimal, strictly scoped changes:

| ID | Introducing Phase | Severity | Root Cause & Affected Files | Minimal Fix Implemented | Verification |
| --- | --- | --- | --- | --- | --- |
| **QA-01** | Phase 03 | **High (Integration / Validation)** | In `/template-parts/footer/footer-1.php:4-7`, the mobile `.kh-quick-call` button prioritized legacy `$contact['phone']` ahead of `$phone_items[0]` from the centralized telephone menu and built `'tel:' . $phone_link` directly without running `khaghani_parse_tel_url()`. When a centralized telephone menu was configured alongside a stored legacy phone, the Contact Us primary CTA (`$phone_items[0]`) and mobile quick-call button dialed different numbers, and malformed short legacy values bypassed 3–20 digit `tel:` validation. | Reused `$phone_items[0] ?? null` as `$quick_phone` in `/template-parts/footer/footer-1.php`, matching `khaghani_get_primary_phone()` and `/templates/page-contact.php:11` (centralized menu first, validated legacy phone second). Updated the legacy phone helper text in `/inc/theme-options/sections/header-1.php:35` for consistency. | **STATIC VERIFIED** |
| **QA-02** | Pre-existing / Phase 03.3 surface | **Medium (Security / URL Scheme)** | `/inc/theme-options/admin.php:55,59,60` sanitized `map_url`, `instagram_url`, and `whatsapp_url` with `esc_url_raw()` without restricting protocols to `['http', 'https']`, permitting non-HTTP schemes (`mailto:`, `ftp:`, `tel:`, etc.) in stored URLs. `/template-parts/footer/footer-1.php:12,54` also rendered `$instagram` without `['http', 'https']` protocol filtering. | Switched `map_url`, `instagram_url`, and `whatsapp_url` sanitization in `/inc/theme-options/admin.php` and `$instagram` retrieval/output in `/template-parts/footer/footer-1.php` to `khaghani_sanitize_social_url()` + `esc_url($instagram, ['http', 'https'])`. | **STATIC VERIFIED** |
| **QA-03** | Phase 03 | **Low (Performance)** | `khaghani_get_telephone_menu_items()` in `/inc/contact.php:112` queried `wp_get_nav_menu_object()` and `wp_get_nav_menu_items()` on every call with no per-request cache. Pages rendering both Contact Us (`/templates/page-contact.php:10`) and Footer (`/template-parts/footer/footer-1.php:6`) repeated the same menu query, validation, and deduplication twice per request. | Added a lightweight per-request static cache inside `khaghani_get_telephone_menu_items()` keyed by `$menu_id`, `$include_fallback`, and `$legacy_phone` so repeated calls in one request reuse validated items while mid-request option updates never read stale data. | **STATIC VERIFIED** |
| **QA-04** | Phase 02 / Phase 03.3 | **Low (Stability)** | `/inc/theme-options/admin.php:204-207` (including `khaghani-admin-social-networks`) and `/inc/enqueue.php:67,71` (`about.css`, `contact.css`) invoked `filemtime()` without `file_exists()` guards, unlike `articles.css` and core styles (`inc/enqueue.php:23,38,76`). | Added `file_exists()` guards with fallback to `wp_get_theme()->get('Version')` in `/inc/theme-options/admin.php:203-211` and `/inc/enqueue.php:66-74`. | **STATIC VERIFIED** |

**Approved Design & Scope Preservation:** Zero changes were made to approved Contact Us icons, the Phase 03.3 WhatsApp brand mark, the Phase 03.4 Social Networks admin layout, About Us templates/styles, Blog templates/styles, or WooCommerce templates.

---

## 3. Phase-by-Phase Integration Audit

### Phase 01 & Phase 02 — Blog Architecture, UX & Technical SEO
- **Templates & Helpers (`/inc/articles.php`, `/inc/seo-fallback.php`, `/rank-math.php`, `/search.php`, `/template-parts/articles/*.php`, `/assets/css/articles.css`):**
  - `khaghani_has_seo_plugin()` checks Rank Math, Yoast SEO, AIOSEO, SEOPress, and The SEO Framework before emitting any fallback meta description, non-singular paginated canonical, robots directive, OG/Twitter tags, or `@graph` JSON-LD.
  - Singular posts never emit a duplicate `<link rel="canonical">` (gated by `!is_singular()`, delegating to WordPress core `rel_canonical()`).
  - Article search (`?post_type=post&s=...`) emits `noindex, follow` via `wp_robots` and suppresses canonical, OG/Twitter, and JSON-LD.
  - `rank-math.php` guards `\RankMath\Helper::get_settings()` with `class_exists('\RankMath\Helper')` and shares `khaghani_is_article_search()`.
  - `breadcrumbs.php` checks Rank Math → Yoast → AIOSEO → SEOPress before falling back to `khaghani_article_breadcrumb_items()`, which is the single source of truth shared with `BreadcrumbList` JSON-LD.
  - `single.php` maintains clean semantic `<article>` boundaries (breadcrumbs, post navigation, related articles, and comments all sit outside `<article>`).
  - **Status:** `STATIC VERIFIED` (runtime SEO plugin toggles and Rich Results validation: `NOT TESTED`).

### Phase 02 — About Us & Contact Us
- **About Us (`/templates/page-about.php`, `/inc/about/settings.php`, `/template-parts/about/*.php`, `/assets/css/about.css`):**
  - Isolated under `.kh-about-page` with zero CSS leakage into Contact Us, Blog, Footer, or WooCommerce.
  - `/template-parts/about/contact.php` links cleanly to `khaghani_contact_page_url()` with no duplicated phone or social logic.
  - Meta box save verifies `khaghani_about_nonce` and `current_user_can('edit_post', $id)` with full field sanitization.
- **Contact Us (`/templates/page-contact.php`, `/inc/contact.php`, `/assets/css/contact.css`):**
  - Single `<h1>`, conditional rendering of all optional sections, safe handling of empty phone/social/address/email/hours values.
  - **Status:** `STATIC VERIFIED`.

### Phase 03 — Centralized Telephone Menu
- **Integration (`/inc/contact.php`, `/template-parts/components/phone-list.php`, `/template-parts/footer/footer-1.php`, `/templates/page-contact.php`, `/inc/theme-options/sections/header-1.php`, `/inc/content-admin.php`):**
  - Native `wp_get_nav_menus()` dropdown in Theme Settings; deleted/unset/empty menus fall back cleanly to validated legacy `header_1[phone]`.
  - Strict `tel:` scheme validation (`khaghani_parse_tel_url()`) normalizes Persian/Arabic numerals and rejects non-`tel:` schemes (`javascript:`, `data:`, `http:`, `https:`, `mailto:`), control characters, and invalid digit counts (`< 3` or `> 20`).
  - Export/import in `inc/content-admin.php` exports both `phone_menu` ID and `phone_menu_slug` and resolves by ID+slug or slug fallback via `khaghani_resolve_imported_phone_menu()`.
  - Fixed **QA-01** (mobile `.kh-quick-call` primary phone source alignment) and **QA-03** (per-request static cache).
  - **Status:** `STATIC VERIFIED`.

### Phase 03.2 & Phase 03.3 — Contact Icons, WhatsApp Precision Fix & Extensible Social Networks
- **Icons (`/inc/contact.php`, `/inc/social-networks.php`, `/assets/css/contact.css`):**
  - `khaghani_contact_icon()` serves all 9 Contact Us icons (`viewBox="0 0 24 24"`, `aria-hidden="true"`, `focusable="false"`).
  - Official open-ring WhatsApp brand mark (`fill-rule="evenodd" clip-rule="evenodd"`) and scoped `.contact-page .contact-icon--whatsapp{fill:currentColor;stroke:none}` verified intact; no global `svg` rules interfere (`reset.css` only sets `display:block;max-width:100%`).
  - Built-in social icons delegate `whatsapp` and `instagram` to `khaghani_contact_icon()` as single source of truth.
- **Extensible Social Networks (`/inc/social-networks.php`, `/inc/theme-options/admin.php`, `/inc/theme-options/sections/header-1.php`, `/assets/js/admin-social-networks.js`, `/templates/page-contact.php`):**
  - Backward-compatible migration: sites that have not yet saved managed social networks automatically display legacy `whatsapp_url` and `instagram_url` via `khaghani_get_legacy_social_networks()`.
  - Deleted/invalid SVG or Media Library attachments fall back cleanly to built-in SVG icons without warnings or broken images.
  - Export/import preserves `social_networks_managed` and validates `social_networks` item schema (max 50 on import, capped at 30 on sanitize; scalar types enforced).
  - **Status:** `STATIC VERIFIED`.

### Phase 03.4 — Social Networks Admin UI Layout Refinement
- **Admin UI (`/inc/theme-options/admin.php`, `/inc/theme-options/sections/header-1.php`, `/assets/css/admin-settings.css`, `/assets/js/admin-social-networks.js`):**
  - Social Networks manager renders via `khaghani_render_contact_social_section()` directly below `</tbody></table>` inside the Contact `<form>` (avoiding WordPress `form-table` fixed `174px` column constraint while keeping all inputs inside the unified `options.php` settings form).
  - Header and icon-section live previews stay synchronized on built-in icon change, sanitized SVG AJAX upload, Media Library selection, and clear actions.
  - All admin styles remain scoped to `.wrap.kh-settings` and enqueued strictly on `toplevel_page_khaghani-settings`.
  - **Status:** `STATIC VERIFIED` (browser RTL layout & responsive verification: `NOT TESTED`).

---

## 4. Cross-Feature Integration Matrix

| Integration Area | Verified Behavior | Status |
| --- | --- | --- |
| **1. Centralized Telephone Menu & Footer** | Footer renders `template-parts/components/phone-list.php` (`context => 'footer'`) with centralized menu items + validated legacy fallback; hides phone row cleanly when empty. | `STATIC VERIFIED` |
| **2. Centralized Telephone Menu & Contact Us** | Hero CTA, single-phone direct block, Methods phone card (`phone-list.php`, `context => 'contact'`), and Final CTA all derive from `khaghani_get_telephone_menu_items(true)`. | `STATIC VERIFIED` |
| **3. Centralized Telephone Menu & Mobile Quick-Call** | **Fixed (QA-01):** `footer-1.php` now sets `$quick_phone = $phone_items[0] ?? null` so mobile `.kh-quick-call` always matches Contact Us primary CTA and enforces `khaghani_parse_tel_url()` validation. | `STATIC VERIFIED` |
| **4. Social Networks Admin & Contact Us Frontend** | `khaghani_get_social_networks(true)` filters to enabled rows with non-empty label & validated `http`/`https` URL; WhatsApp/Instagram preserve `.contact-method-whatsapp` / `.contact-method-instagram` card styling; custom SVGs re-sanitized on render with unique per-render clipPath IDs (`__SEQ__`). | `STATIC VERIFIED` |
| **5. Social Networks & Legacy Contact Settings** | Unmanaged legacy sites inherit `whatsapp_url`/`instagram_url`; legacy footer Instagram card hardened to `http`/`https` (**QA-02**); saving older options payloads without `social_networks` keys preserves existing managed social networks (`admin.php:66-69`). | `STATIC VERIFIED` |
| **6. Settings Export / Import Integration** | `inc/content-admin.php` round-trips `shared`, `contact` (including `phone_menu`, `phone_menu_slug`, `social_networks_managed`, `social_networks`), `search`, and `brands` through `khaghani_sanitize_options()`. | `STATIC VERIFIED` |
| **7. Contact Us Icons & Global Styles** | Scoped `.contact-page .contact-icon` and `.contact-page .contact-icon--whatsapp` have zero conflicting global SVG rules across all 24 CSS files; `contact.css` loads only on `templates/page-contact.php`. | `STATIC VERIFIED` |
| **8. Theme Settings Admin Tabs & Assets** | `admin-settings.css`, `admin-settings.js`, `admin-hero.js`, `admin-social-networks.js`, and `wp_enqueue_media()` load exclusively when `$hook === 'toplevel_page_khaghani-settings'`; tab switching & invalid-input panel reveal in `admin-settings.js` work with the unified form. | `STATIC VERIFIED` |
| **9. Blog & SEO Plugin Coexistence** | `khaghani_seo_fallback_active()` short-circuits completely when Rank Math, Yoast, AIOSEO, SEOPress, or TSF is active; `rank-math.php` safely guards `\RankMath\Helper`. | `STATIC VERIFIED` *(runtime toggle `NOT TESTED`)* |

---

## 5. Regression Audit Checklist

| Theme Area | Inspection Summary | Status |
| --- | --- | --- |
| **Header & Navigation (`/header.php`, `/template-parts/header/header-1.php`, `/inc/setup.php`)** | Custom logo, live product search, location modal, header call button, primary nav/mega-menu, skip link (`#main` vs `#primary`) intact; zero regressions. | `STATIC VERIFIED` |
| **Footer (`/footer.php`, `/template-parts/footer/footer-1.php`)** | All 4 columns, Instagram card (hardened in **QA-02**), centralized phone list, categories, quick links, copyright bar, and mobile quick-call (fixed in **QA-01**) intact. | `STATIC VERIFIED` |
| **Homepage (`/front-page.php`)** | Article index delegation (`khaghani_is_article_index_request()`), hero, search, advantages, home sections, introduction intact; `home.css`/`hero.css`/`search.css` conditional enqueue intact. | `STATIC VERIFIED` |
| **Blog Archive (`/home.php`, `/archive.php`, `/template-parts/articles/archive.php`)** | Category pills, scoped search banner, clickable thumbnails, pagination, editorial section below grid, and page 2+ description suppression intact. | `STATIC VERIFIED` |
| **Single Article (`/single-post.php`, `/template-parts/articles/single.php`)** | Clean `<article>` boundary, breadcrumbs, meta + reading time, author archive link, prev/next nav, 3-tier related articles, and comments count/pagination intact. | `STATIC VERIFIED` |
| **Blog Search (`/search.php`)** | Scoped article search routes through `khaghani_is_article_search()` cleanly; untyped global search fallback unchanged (deferred per Phase 02 report). | `STATIC VERIFIED` |
| **About Us (`/templates/page-about.php`, `/template-parts/about/*.php`)** | Section toggles, hero, story, cards, FAQ, and contact CTA linking to `khaghani_contact_page_url()` intact; `about.css` `filemtime()` guarded (**QA-04**). | `STATIC VERIFIED` |
| **Contact Us (`/templates/page-contact.php`)** | Hero, direct call, centralized phone list, extensible social network cards, WhatsApp brand mark, outline icons, address/map, email, hours, final CTA intact; `contact.css` `filemtime()` guarded (**QA-04**). | `STATIC VERIFIED` |
| **WooCommerce Shop / Category / Single Product / Cart / Account** | `inc/woocommerce/bootstrap.php`, `template-parts/components/product-single/product-single.php`, and WooCommerce enqueues untouched; zero regressions introduced. | `STATIC VERIFIED` |
| **WordPress Theme Settings Panel (`/inc/theme-options/admin.php`)** | All 6 tabs (`contact`, `home`, `search`, `shared`, `transfer`, `creator`) preserved; Social Networks full-width section sits cleanly inside Contact panel form; admin enqueues `filemtime()` guarded (**QA-04**). | `STATIC VERIFIED` |
| **WordPress Appearance → Menus (`/inc/setup.php`, `/functions.php`)** | Native `primary` and `footer` locations preserved; telephone menu reads any existing WP nav menu without altering core menu admin or breaking `khaghani_remap_legacy_vin_menu_link()`. | `STATIC VERIFIED` |
| **WordPress Media Library (`wp_enqueue_media`, `upload_mimes`)** | `upload_mimes` filter is NEVER modified globally; added solely inside `khaghani_ajax_upload_social_svg()` wrapped in `try { ... } finally { remove_filter(...); }`. | `STATIC VERIFIED` |
| **License Fallback (`/inc/license-fallback.php`)** | When license is invalid, theme returns early in `functions.php:6` before loading feature modules; no fatal cross-dependencies in `header.php`/`footer.php`/`front-page.php`. | `STATIC VERIFIED` |

---

## 6. Security Review Results

| Security Control | Audited Surfaces | Result |
| --- | --- | --- |
| **Authentication & Capabilities** | `manage_options` on settings page (`admin.php:81`), import handler (`content-admin.php:188`), and `manage_options` + `upload_files` on SVG AJAX upload (`social-networks.php:555`); `edit_post` / `edit_term` on meta box / term saves (`content-admin.php:48,75`, `about/settings.php:208`). | `STATIC VERIFIED` |
| **CSRF / Nonce Verification** | `settings_fields('khaghani_settings')` & `settings_fields('khaghani_shared_copy')`; `check_ajax_referer('khaghani_social_admin', 'nonce')`; `check_admin_referer('khaghani_import_content')`; `wp_verify_nonce()` on page copy, term copy, and About meta saves. | `STATIC VERIFIED` |
| **SVG Upload & Rendering Sanitization** | 128 KB limit, UTF-8/null-byte check, `DOCTYPE`/`ENTITY`/`xml-stylesheet` rejection, `LIBXML_NONET` + PHP 7.4 `libxml_disable_entity_loader(true)`, strict DOM allowlist (13 tags, geometric attributes only), rejection of `<script>`, `<foreignObject>`, `<style>`, `on*` events, `href`/`xlink:href`/`src`/`style`/`action`, `javascript:`/`vbscript:`/`data:`/`http(s):`/`url()` (except local `clip-path`), full DOM re-serialization, uploads-directory `realpath()` confinement on read, re-sanitization before inline output, and scoped `try/finally` `upload_mimes`. | `STATIC VERIFIED` |
| **URL & `tel:` Validation** | `khaghani_parse_tel_url()` enforces `tel:` scheme + 3–20 normalized digits; `khaghani_sanitize_social_url()` enforces `http`/`https` only on social network URLs AND (via **QA-02**) on `map_url`, `instagram_url`, `whatsapp_url`, and footer Instagram output. | `STATIC VERIFIED` |
| **Contextual Output Escaping & DOM Safety** | All PHP templates verified for `esc_html`, `esc_attr`, `esc_url` (with protocol arrays for `tel` and `http`/`https`), `esc_textarea`, `wp_kses_post`, and `wp_json_encode(..., JSON_HEX_TAG \| JSON_HEX_AMP)`. `admin-social-networks.js` uses `DOMParser('image/svg+xml')` + `document.importNode`, `textContent`, and `document.createElement('img')` with **zero** `innerHTML` / `outerHTML` / `insertAdjacentHTML` / `eval` calls. | `PASS` (JS sink scan) / `STATIC VERIFIED` (PHP) |
| **Direct File Access Guards** | Automated check across all 88 theme `.php` files confirms 100% include `defined('ABSPATH') || exit;`. | `PASS` |

---

## 7. Performance & Maintainability Review

- **Frontend Asset Isolation (`STATIC VERIFIED`):** Admin CSS/JS and `wp_enqueue_media()` load strictly on `toplevel_page_khaghani-settings`. `articles.css` loads only on blog views, `contact.css` only on Contact Us, `about.css` only on About Us, and `home.css`/`hero.css`/`search.css` only on storefront homepage.
- **Database / Menu Query Efficiency (`STATIC VERIFIED`):** **QA-03** eliminated duplicate `wp_get_nav_menu_items()` traversal per request when Contact Us and Footer both render telephone lists. `khaghani_render_sanitized_svg_attachment()` already caches sanitized SVG XML per request, and `khaghani_article_word_count()` caches word counts per post ID per request.
- **Asset Cache-Busting Resilience (`STATIC VERIFIED`):** **QA-04** aligned all Phase 02–03.4 `filemtime()` calls with `file_exists()` fallbacks.
- **Zero-JS Frontend Scope Preserved (`PASS`):** Blog, Contact Us, Telephone Menu, and Social Networks frontend rendering require zero additional frontend JavaScript or external network requests.
- **PHP 7.4 Compatibility (`PASS`):** Automated scan across all 88 PHP files found **0** PHP 8.0+ functions or syntax constructs (`str_contains`, `str_starts_with`, `str_ends_with`, `array_is_list`, `match`).

---

## 8. Technical Verification Matrix

| Verification Check | Method Executed | Status | Evidence / Notes |
| --- | --- | --- | --- |
| **PHP Lexical Delimiter & String Balance (All 88 PHP files)** | Automated Node.js PHP tokenizer across entire theme (`88` `.php` files) | **PASS** | `phpLexErrors: []` — balanced `()`, `[]`, `{}`, strings, heredocs, and comments across all 88 files. |
| **PHP 7.4 Compatibility Scan (All 88 PHP files)** | Automated static regex scan via Node.js | **PASS** | `php8Hits: []` — zero PHP 8.0+-only constructs found. |
| **`ABSPATH` Guard Verification (All 88 PHP files)** | Automated static scan via Node.js | **PASS** | `missingAbspath: []` — 88/88 PHP files guarded. |
| **Internal Function Symbol Resolution (224 `khaghani_*` functions)** | Automated symbol index + call-site checker across all Phase 01–04 files | **PASS** | `undefinedCalls: []` — all `khaghani_*` calls resolve to defined functions. |
| **JavaScript Syntax Check (All 14 JS files)** | `node --check` executed on every `.js` file in the theme | **PASS** | `jsErrors: []` — 14/14 JS files syntactically valid. |
| **Admin JS Dangerous DOM Sink Scan** | Automated scan of `admin-social-networks.js` and `admin-settings.js` | **PASS** | `jsSinks: []` — zero `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, or `eval`. |
| **CSS Syntax & Custom Property Resolution (All 24 CSS files)** | Automated brace/paren parser + `var(--...)` check against `variables.css` and local declarations | **PASS** | `cssErrors: []`, `undefinedCssVars: []` across `articles.css`, `contact.css`, and `admin-settings.css`. |
| **Scoped `upload_mimes` & WhatsApp Icon Integrity** | Automated grep/assertion across all 88 PHP files + `contact.css` | **PASS** | `uploadMimesFiles: ["inc/social-networks.php"]`; `whatsappIntact: true`. |
| **Unauthorized Framework / Preview File Audit** | Full workspace file tree scan | **PASS** | `forbiddenFiles: []` — zero React, TypeScript, Tailwind, Vite, `package.json`, or preview files. |
| **Cross-Phase Integration, Security & Regression Code Audit** | Full line-by-line source inspection of Phases 01–04 files | **STATIC VERIFIED** | Confirmed & fixed 4 defects (**QA-01** to **QA-04**); all other integration and security surfaces verified statically. |
| **PHP Interpreter Syntax Lint (`php -l`)** | Checked binary availability (`which php`) | **NOT TESTED** | `php` binary is not installed in this container. Run `find . -name '*.php' -exec php -l {} +` on a PHP 7.4+ host. |
| **WordPress Coding Standards (`phpcs`) / Static Analysis (`phpstan`)** | Checked binary availability | **NOT TESTED** | `phpcs` and `phpstan` are not installed in this container. |
| **Live WordPress / WooCommerce Runtime & Database Persistence** | Requires PHP + MySQL + WordPress + WooCommerce runtime | **NOT TESTED** | Verify settings save, telephone menu selection/deletion, SVG AJAX upload (valid + malicious payloads), Media Library selection, and JSON export/import on staging. |
| **SEO Plugin Coexistence Runtime Toggle** | Requires live WP with Rank Math, Yoast, AIOSEO, SEOPress, TSF | **NOT TESTED** | Toggle each SEO plugin active/inactive and inspect rendered `<head>` for zero duplicate meta/canonical/OG/JSON-LD tags. |
| **Browser Visual, RTL, Responsive & Accessibility Verification** | Requires real desktop & mobile browsers (360px, 768px, 1280px+) | **NOT TESTED** | Verify Contact Us icons, WhatsApp brand mark, Social Networks Admin UI card layout, Footer phone list, mobile `.kh-quick-call`, and Blog Archive/Single RTL rendering in Chrome/Firefox/Safari. |
| **Untyped Global Search Styling (`/search.php:13-20`)** | Carried over from Phase 02 scope boundary | **DEFERRED** | Intentional deferral from Phase 02; scoped article search (`?post_type=post`) is complete. |

---

## 9. Modified & Created Files in Phase 04

- **Modified (5 files):**
  1. `/template-parts/footer/footer-1.php` — Fixed **QA-01** (aligned mobile `.kh-quick-call` with centralized telephone menu primary source `$phone_items[0]`) and **QA-02** (restricted footer Instagram URL to `http`/`https`).
  2. `/inc/theme-options/sections/header-1.php` — Aligned legacy phone helper description with **QA-01**.
  3. `/inc/theme-options/admin.php` — Fixed **QA-02** (`http`/`https` sanitization on `map_url`, `instagram_url`, `whatsapp_url`) and **QA-04** (`file_exists()` guards on admin asset `filemtime()`).
  4. `/inc/contact.php` — Fixed **QA-03** (per-request static cache in `khaghani_get_telephone_menu_items()`).
  5. `/inc/enqueue.php` — Fixed **QA-04** (`file_exists()` guards on `about.css` and `contact.css` `filemtime()`).
- **Created (1 file):**
  1. `/PHASE-04-INTEGRATION-REGRESSION-QA-REPORT.md` — Phase 04 integration, regression, security, performance, and verification report.

---

## 10. Recommended Live Staging Verification Checklist

Before production release, execute the following runtime checks on a real PHP 7.4+ WordPress + WooCommerce staging environment:
1. Run `find . -name '*.php' -print0 | xargs -0 -n1 php -l` to confirm zero PHP syntax errors under the target PHP runtime.
2. Test **Telephone Menu**: select a menu with multiple `tel:` items, verify Footer, Contact Us (Hero CTA, phone list, Final CTA), and mobile `.kh-quick-call` all use the centralized menu; delete or empty the menu and confirm seamless legacy fallback.
3. Test **Social Networks Admin & Contact Us**: add, edit, disable, reorder, and delete entries; upload both a clean SVG and a malicious SVG (`<script>`, `onload`, `DOCTYPE`, `foreignObject`) to verify rejection; pick a Media Library image and delete an attachment to confirm graceful fallback; verify full-width RTL card layout at 1280px, 900px, and 360px.
4. Test **Export / Import**: export JSON from Transfer tab and re-import to confirm `phone_menu`, `social_networks`, `shared` copy, and `brands` persist intact.
5. Test **Blog & SEO**: inspect `<head>` on Blog Home, Category/Tag/Author/Date page 1 & page 2+, Single Post, and Article Search both with no SEO plugin active and with Rank Math (or Yoast/AIOSEO/SEOPress/TSF) active.
