# PHASE 02 — Blog Architecture, UX & Technical SEO Implementation Report

- **Theme:** Khaghani Shop (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`, Persian RTL)
- **Phase Scope:** Blog Archive, Single Article, and Blog Technical SEO (excluding About Us, Contact Us, Telephone Menu, Header/Footer, and WooCommerce)
- **Reference Audit:** `/PHASE-01-PROJECT-TECHNICAL-AUDIT.md`

---

## A. Executive Summary

This phase delivered an engineering-level upgrade to the theme's Blog Archive, Single Article, and Blog Technical SEO subsystems while preserving the existing native WordPress PHP/CSS architecture, Persian RTL layout conventions, and design tokens in `/assets/css/variables.css`.

Key outcomes:
1. **Blog Logic & Archive Architecture (`/inc/articles.php`, `/template-parts/articles/*.php`):** Centralized article view/search detection (`khaghani_is_article_search()`, `khaghani_is_article_blog_view()`), deterministic Persian reading-time calculation (`khaghani_article_reading_time()`), normalized excerpts (`khaghani_article_excerpt()`), `?m=YYYYMMDD`-safe date parsing (`khaghani_article_query_date_parts()`), shared visible/schema breadcrumb generation (`khaghani_article_breadcrumb_items()`), and a 3-tier related-articles query (`khaghani_related_articles()`: category → tag → latest published).
2. **Archive & Single Article UX (`/template-parts/articles/*.php`, `/assets/css/articles.css`):** Made card thumbnails clickable with accessible non-duplicated semantics, persisted category filter pills with `.is-active` styling on paginated pages, suppressed duplicate descriptions on page 2+ across all archive types (including author and date archives), moved Posts-page native content and bottom SEO copy into a dedicated `.kh-articles__editorial` section below the grid, added active scope banners with reset links on scoped article searches, fixed single-post `<article>` semantic boundaries by moving breadcrumbs, post navigation, related articles, and comments outside `<article>`, linked author boxes to author archives, displayed comment counts, and upgraded typography, contrast (WCAG 2.2 AA), reduced-motion handling, and responsive behavior.
3. **Plugin-Compatible Technical SEO (`/inc/seo-fallback.php`, `/rank-math.php`, `/template-parts/articles/breadcrumbs.php`):** Added a standalone SEO fallback module that activates **only** on blog views when no supported SEO plugin (Rank Math, Yoast SEO, AIOSEO, SEOPress, The SEO Framework) is active. Emits real-data meta descriptions, self-referencing paginated archive canonicals (without duplicating WordPress core `rel_canonical()` on singular posts), `noindex, follow` on article search, Open Graph & Twitter tags, and Schema.org `@graph` JSON-LD (`BlogPosting`, `Blog`/`CollectionPage` + `ItemList`, `BreadcrumbList`). Hardened `rank-math.php` with `class_exists('\RankMath\Helper')` guards and extended `breadcrumbs.php` to support Rank Math, Yoast, AIOSEO, and SEOPress.

---

## B. Original Problems Identified & Resolution Status

All issues below were confirmed directly in repository source code during Phase 01 (`PHASE-01-PROJECT-TECHNICAL-AUDIT.md`):

| Problem | Phase 01 ID | Resolution Status |
| --- | --- | --- |
| No standalone SEO metadata, archive canonicals, social tags, or JSON-LD fallback when no SEO plugin is active | `SEO-01` | **Resolved** (`/inc/seo-fallback.php`, `/functions.php`) |
| Post navigation, related articles, and comments nested inside `<article>` on single posts | `SEO-02` | **Resolved** (`/template-parts/articles/single.php`, `/template-parts/articles/header.php`) |
| Article card thumbnails and fallback graphic areas were not clickable links | `SEO-03` | **Resolved** (`/template-parts/articles/card.php`, `/assets/css/articles.css`) |
| Featured single image lacked explicit `sizes` attribute; cards requested `'large'` instead of `'medium_large'`; missing title alt fallback on featured images | `SEO-04` | **Resolved** (`/template-parts/articles/image.php`) |
| Author/date archive descriptions repeated on page 2+; Posts-page native content crammed into centered intro header; bottom SEO copy reused muted `.kh-articles__description` | `SEO-05` | **Resolved** (`/inc/articles.php`, `/template-parts/articles/archive.php`, `/template-parts/articles/archive-header.php`, `/assets/css/articles.css`) |
| Paginated fallback breadcrumbs did not link page 1; `rank-math.php` called `\RankMath\Helper::get_settings()` without `class_exists()`; plugin breadcrumbs lacked styling | `SEO-06` | **Resolved** (`/inc/articles.php`, `/template-parts/articles/breadcrumbs.php`, `/rank-math.php`, `/assets/css/articles.css`) |
| Date archive titles retained default WordPress prefixes | `SEO-07` | **Resolved** (`/inc/articles.php`) |
| Category filter pills disappeared on tag/author/date/search archives and lost active state on page 2+ | `BLOG-01` | **Resolved** (`/template-parts/articles/archive.php`, `/assets/css/articles.css`) |
| Related posts disappeared when fewer than 3 same-category posts existed | `BLOG-02` | **Resolved** (`/inc/articles.php`, `/template-parts/articles/related.php`) |
| Card hierarchy inconsistencies (unframed badge over bright images, unstyled titles, variable excerpt lengths, no reading time) | `BLOG-03` | **Resolved** (`/inc/articles.php`, `/template-parts/articles/card.php`, `/template-parts/articles/meta.php`, `/assets/css/articles.css`) |
| Single-post author box lacked author archive link; comments heading omitted count; comment list/form styling incomplete | `BLOG-04` | **Resolved (core UX & styling)** (`/template-parts/articles/single.php`, `/template-parts/articles/comments.php`, `/assets/css/articles.css`; see Section H regarding optional JS share button) |
| Scoped article search lacked active scope banner and reset link; untyped `search.php` fallback unstyled | `BLOG-05` | **Partially Resolved** (scoped article search fully resolved; untyped global `search.php` fallback deferred to avoid modifying global `base.css`/`main.css` outside Phase 02 scope) |
| `inc/enqueue.php` called `filemtime()` on `articles.css` without `file_exists()` guard and duplicated blog view condition | `PERF-01` (blog subset) | **Resolved for blog assets** (`/inc/enqueue.php`) |

---

## C. Changed Files

| File Path | Change Type | Exact Purpose | Related Requirement |
| --- | --- | --- | --- |
| `/inc/seo-fallback.php` | **Created** | Standalone blog technical SEO fallback (plugin detection, meta description, non-singular paginated canonicals, `noindex` on search, OG/Twitter tags, `BlogPosting` / `Blog` / `CollectionPage` / `BreadcrumbList` JSON-LD) | `SEO-01`, Technical SEO & Plugin Compatibility |
| `/functions.php` | Modified | Required `/inc/seo-fallback.php` immediately after `/inc/articles.php` | `SEO-01` |
| `/inc/articles.php` | Modified | Added `khaghani_is_article_search()`, `khaghani_is_article_blog_view()`, `khaghani_article_excerpt()`, `khaghani_article_word_count()`, `khaghani_article_reading_time()`, `khaghani_article_query_date_parts()`, `khaghani_article_date_label()`, `khaghani_article_archive_page_one_url()`, `khaghani_article_breadcrumb_items()`, `khaghani_related_articles()`; updated `khaghani_article_category()` (Rank Math + Yoast primary category) and `khaghani_article_archive_context()` (page 2+ description suppression, separated editorial field, scoped search label/reset URL, clean Persian date titles) | `SEO-05`, `SEO-06`, `SEO-07`, `BLOG-02`, `BLOG-03`, `BLOG-05` |
| `/rank-math.php` | Modified | Reused `khaghani_is_article_search()` and added `class_exists('\RankMath\Helper')` guards before static helper calls | `SEO-06`, Plugin Compatibility |
| `/inc/enqueue.php` | Modified | Used `khaghani_is_article_blog_view()` for `articles.css` enqueue condition and guarded `filemtime()` with `file_exists()` fallback | `PERF-01` (blog subset) |
| `/search.php` | Modified | Switched article search detection to `khaghani_is_article_search()` for array-safe `post_type` handling | `BLOG-05` |
| `/template-parts/articles/archive.php` | Modified | Persistent category pills with `.is-active` across paginated pages (`aria-current="page"` only on page 1), scoped search status banner + reset link, dedicated `.kh-articles__editorial` section below the grid | `SEO-05`, `BLOG-01`, `BLOG-05` |
| `/template-parts/articles/archive-header.php` | Modified | Added `<bdi>` around archive `<h1>` and subtle `.kh-articles__page-badge` indicator when `is_paged()` | `SEO-05`, Archive UX |
| `/template-parts/articles/breadcrumbs.php` | Modified | Added Yoast SEO, AIOSEO, and SEOPress breadcrumb integration alongside Rank Math; unified fallback markup on `khaghani_article_breadcrumb_items()` with page-1 links on paginated archives | `SEO-06`, Plugin Compatibility |
| `/template-parts/articles/card.php` | Modified | Wrapped thumbnail/placeholder in clickable `<a class="kh-article-card__media-link" tabindex="-1" aria-hidden="true">`, layered `.kh-article-card__category` above media, used `khaghani_article_excerpt(0, 28)`, added explicit title/excerpt classes | `SEO-03`, `BLOG-03` |
| `/template-parts/articles/image.php` | Modified | Added explicit responsive `sizes` for single featured (`large`) and archive/related cards (`medium_large`), title `alt` fallback on featured images when attachment alt is empty, and `alt=""` support for decorative linked card thumbnails | `SEO-04`, Performance & Accessibility |
| `/template-parts/articles/meta.php` | Modified | Added inline decorative SVG icons (`aria-hidden="true"`), author archive link on single posts, published/updated `<time datetime="...">`, and estimated reading time | `BLOG-03`, `BLOG-04` |
| `/template-parts/articles/search-form.php` | Modified | Added decorative search SVG icon inside submit button while preserving hidden archive scope fields | Archive UX |
| `/template-parts/articles/pagination.php` | Modified | Added RTL directional arrows (`→` previous, `←` next) and `end_size => 1` | Archive UX & RTL |
| `/template-parts/articles/empty.php` | Modified | Added decorative search icon, clearer empty-archive message, and button-styled CTA (`.kh-articles__empty-cta`) | Archive UX |
| `/template-parts/articles/header.php` | Modified | Moved breadcrumbs out to `single.php` wrapper, added whitespace-safe custom excerpt check, reused precomputed `$args['title']`/`$args['category']` with safe fallbacks | `SEO-02`, Single Article UX |
| `/template-parts/articles/single.php` | Modified | Wrapped view in `<div class="kh-article">`, placed breadcrumbs before `<article>`, closed `</article>` after `<footer class="kh-article__footer">` (tags + linked author box), rendered post navigation, related articles, and comments outside `<article>` | `SEO-02`, `BLOG-04` |
| `/template-parts/articles/related.php` | Modified | Switched to `khaghani_related_articles(get_the_ID(), 3)` 3-tier fallback and safely preserved/restored global `$post` | `BLOG-02` |
| `/template-parts/articles/comments.php` | Modified | Added formatted comment count to `#kh-comments-title`, RTL comment pagination labels, and closed-comments notice | `BLOG-04` |
| `/assets/css/articles.css` | Modified | Rebuilt blog & article styles strictly on `variables.css` tokens with WCAG 2.2 AA contrast on tinted surfaces, full plugin breadcrumb styling, clickable card zoom/elevation, 3-line excerpt clamping, `.kh-articles__editorial` prose styling, long-form Persian single-article typography, complete comment list/form styles, `prefers-reduced-motion`, and mobile breakpoints down to `<= 400px` | `BLOG-01`, `BLOG-03`, `BLOG-04`, `SEO-05`, `SEO-06`, Design & Accessibility |

*Note: Zero files outside the blog/SEO scope were created or modified. Header, Footer, About Us, Contact Us, Telephone settings, Menus, and WooCommerce files remain completely untouched.*

---

## D. Architecture Decisions

1. **Dedicated `/inc/seo-fallback.php` Module:** Keeping technical SEO fallback logic isolated from template rendering (`inc/articles.php`) establishes a clean separation of concerns, keeps `header.php` untouched, and ensures the entire fallback system can short-circuit cleanly via `khaghani_seo_fallback_active()`.
2. **Strict Separation of `<article>` vs. Page-Level Siblings:** On single posts, `<div class="kh-article">` owns the `920px` max-width layout while `<article class="kh-article__entry">` strictly contains the post header, `.entry-content`, and `<footer class="kh-article__footer">` (tags and author bio). Breadcrumbs, `the_post_navigation()`, related articles, and comments sit outside `<article>` as semantic siblings.
3. **Single Source of Truth for Breadcrumbs:** `khaghani_article_breadcrumb_items()` drives both the visible fallback `<nav class="kh-articles__breadcrumbs">` and the fallback `BreadcrumbList` JSON-LD so visible paths and structured data can never drift out of sync.
4. **Accessible Clickable Card Thumbnails Without Duplicate Link Announcements:** Wrapping card images in `<a class="kh-article-card__media-link" tabindex="-1" aria-hidden="true">` with `alt=""` gives mouse/touch users full-area image clickability while preventing keyboard/screen-reader users from hitting three redundant links per card (focus lands cleanly on category, heading title, and "ادامه مطالعه").
5. **Zero-JavaScript Blog Upgrade:** All improvements (reading time, clickable media, category active states, scoped search reset, pagination, author links, comment count, responsive layout) operate with pure PHP, semantic HTML5, and CSS3—preserving the theme's lightweight zero-JS blog architecture and PHP 7.4 compatibility.
6. **Separated Archive Intro vs. Editorial Copy:** Keeping `<header class="kh-articles__intro">` concise (eyebrow, H1, optional page badge, short intro/term description on page 1 only) and moving rich Posts-page Gutenberg content and bottom archive copy into `<section class="kh-articles__editorial">` below the grid preserves above-the-fold scannability and prevents rich HTML blocks from breaking centered header styling.

---

## E. SEO Verification

| SEO Area | Implementation Details |
| --- | --- |
| **SEO Plugin Detection & Zero Duplication** | `khaghani_has_seo_plugin()` detects **Rank Math** (`RANK_MATH_VERSION`, `RankMath`), **Yoast SEO** (`WPSEO_VERSION`, `WPSEO_Options`), **AIOSEO** (`AIOSEO_VERSION`, `aioseo`), **SEOPress** (`SEOPRESS_VERSION`, `seopress_init`), and **The SEO Framework** (`THE_SEO_FRAMEWORK_VERSION`, `the_seo_framework`). When any is active, `khaghani_seo_fallback_active()` returns `false` and the theme outputs **zero** meta descriptions, canonicals, OG/Twitter tags, or JSON-LD. |
| **Meta Titles** | WordPress core `title-tag` (`add_theme_support('title-tag')`) remains the sole `<title>` owner. In fallback mode, `khaghani_seo_document_title_parts()` (`document_title_parts`, priority 20) refines date archive titles, article search titles, and paginated `صفحه X` parts without overriding SEO plugins. |
| **Meta Descriptions** | Emitted only in fallback mode from real content (post custom excerpt → post content, Posts page excerpt/content → site tagline, term description, author bio), stripped of shortcodes/HTML and safely truncated at ~160 multibyte characters. Omitted on password-protected posts and article search. |
| **Canonical URLs & Pagination** | On singular posts, WordPress core `rel_canonical()` handles `<link rel="canonical">`; `khaghani_seo_head_fallback()` explicitly gates `<link rel="canonical">` behind `!is_singular()` so duplicate canonical tags are never emitted. On paginated archives (blog home, category, tag, author, date), `khaghani_seo_canonical_url()` outputs self-referencing paginated canonicals (`/page/N/` or `?paged=N`, handling `?m=YYYYMMDD` date queries cleanly). Omitted on article search. |
| **Robots Directives** | `khaghani_seo_robots_fallback()` hooks native `wp_robots` (priority 20) in fallback mode to emit `noindex, follow` on article search results while keeping indexable archives clean. |
| **Open Graph & Twitter Cards** | Fallback emits `og:locale`, `og:type` (`article` on single posts, `website` on archives), `og:site_name`, `og:title`, `og:description`, `og:url`, `og:image` (+ `width`, `height`, `alt` when available), `article:published_time`, `article:modified_time`, `article:section`, `article:tag`, and `twitter:card` (`summary_large_image` when image exists, else `summary`), `twitter:title`, `twitter:description`, `twitter:image`. Omitted on search and password-protected post internals. |
| **Structured Data (JSON-LD)** | Fallback outputs a single Schema.org `@graph` JSON-LD script encoded with `wp_json_encode(..., JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_HEX_TAG \| JSON_HEX_AMP)`: **Single published unprotected post:** `BlogPosting` (`@id`, `mainEntityOfPage`, `url`, `headline`, `inLanguage`, `datePublished`, `dateModified`, plus real-only `description`, `author` with archive URL, `publisher` + `custom_logo`, `image`, `articleSection`, `keywords`, `wordCount`) + `BreadcrumbList`. **Indexable archives:** `Blog` (main blog) or `CollectionPage` (category/tag/author/date) with real `mainEntity` `ItemList` of rendered published unprotected posts + `BreadcrumbList`. Zero fabricated ratings, prices, FAQs, or placeholder authors. |
| **Breadcrumbs** | `template-parts/articles/breadcrumbs.php` checks Rank Math → Yoast → AIOSEO → SEOPress in order and falls back to semantic `<nav aria-label="مسیر راه‌یابی"><ol>...</ol></nav>` linking page 1 on paginated archives. |
| **Images** | Featured single images use `'large'` with explicit `sizes="(max-width: 960px) calc(100vw - 32px), 920px"`, `loading="eager"`, `fetchpriority="high"`, and fallback `alt` to article title when attachment alt is empty. Archive/related cards use `'medium_large'` with layout-accurate `sizes`, lazy loading (except first archive card LCP image), and `decoding="async"`. |

---

## F. Design and Accessibility

- **Design System Fidelity:** `/assets/css/articles.css` exclusively uses existing custom properties defined in `/assets/css/variables.css` (`--primary-blue`, `--primary-dark`, `--accent-blue-light`, `--bg-light`, `--white`, `--text-dark`, `--text-muted`, `--border-color`, `--radius-sm/md/lg/xl`, `--shadow-sm/md`, `--font-weight-*`). Verified programmatically: all 37 CSS tokens referenced are defined in `variables.css`.
- **Contrast (WCAG 2.2 AA):** Body copy on tinted surfaces (`.kh-articles__intro`, `.kh-articles__scope`, `.kh-articles__empty`, `.kh-article__author`, `.kh-article__featured figcaption`, `.kh-article__content blockquote`, `.comment-respond`) uses `var(--text-dark)` (`#1D2024`) rather than `var(--text-muted)` (`#64748B`), avoiding sub-4.5:1 contrast on `#EBF3FD` and `#F7F8FA`. Primary buttons (`#FFFFFF` on `#1260D5`) maintain 5.65:1 contrast.
- **Heading & Landmark Hierarchy:** Single `<h1>` per archive and single post; cards use `<h2>` on archives and `<h3>` inside `<section class="kh-article__related">` (under its `<h2>` heading); clear `<main id="primary" tabindex="-1">`, `<nav aria-label="...">`, `<article>`, `<header>`, `<footer>`, `<aside>`, and `<section aria-labelledby="...">` landmarks.
- **Keyboard, Focus & Motion:** Clear `2px solid var(--primary-blue)` `:focus-visible` outlines with `3px` offset on all links, buttons, inputs, and textareas; `>= 44px` minimum height on inputs, submit buttons, CTA buttons, and pagination links (`40px` min-height on category pills); `@media (prefers-reduced-motion: reduce)` disables hover transforms and transitions.
- **RTL & BiDi Safety:** Logical CSS properties (`margin-block-*`, `padding-inline-*`, `inset-inline-start`, `border-inline-start`), `<bdi>` on dynamic titles/breadcrumbs, `unicode-bidi: plaintext` on prose/excerpts/comments, LTR code blocks (`pre`), and RTL-correct directional arrows (`→` previous, `←` next / read more).
- **Responsive Breakpoints:** 3-column desktop grid → 2-column at `<= 900px` → single-column grid & stacked post navigation at `<= 580px`, stacked toolbar/scope bar at `<= 680px`, and stacked search form at `<= 400px`.

---

## G. Quality Assurance Results

*Environment note: This execution container provides Node.js (`v22`) and standard Linux utilities, but does **not** include PHP (`php: not found`), WP-CLI, MySQL, WordPress runtime, SEO plugins, a headless browser, or an initialized `.git` repository. Every test below distinguishes executed static verification from runtime checks that require a live WordPress environment.*

| Test Name | Test Method | Result | Evidence or Explanation |
| --- | --- | --- | --- |
| **PHP Lexical Delimiter & String Balance Check** | Custom character-level PHP tokenizer run via `node -e` across all 19 modified/created PHP files | **PASS** | `ALL 19 PHP FILES PASSED LEXICAL DELIMITER & STRING CHECK (0 errors).` Verified balanced `()`, `{}`, `[]`, and terminated strings/comments. |
| **PHP 7.4 Compatibility Static Check** | Static regex scan via `node -e` across all 19 PHP files for PHP 8.0+ constructs (`str_contains`, `str_starts_with`, `str_ends_with`, `array_is_list`, `match`) | **PASS** | 0 PHP 8.0+-only constructs found; theme `Requires PHP: 7.4` preserved. |
| **ABSPATH Security Guard Check** | Automated check via `node -e` across all 19 PHP files | **PASS** | All 19 PHP files include `defined('ABSPATH') \|\| exit;` guard. |
| **Internal Function Resolution Check** | Automated symbol index (`khaghani_*`) across all theme `.php` files via `node -e` | **PASS** | Checked 201 `khaghani_*` definitions across the theme; 0 undefined `khaghani_*` calls in any modified/created file. |
| **Contextual Output Escaping Audit** | Automated `echo` line-by-line audit across all 19 PHP files + manual code inspection | **PASS** | All dynamic HTML/attribute/URL outputs use `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`, `khaghani_editorial_html()`, `wp_json_encode()` (with `JSON_HEX_TAG \| JSON_HEX_AMP`), or core WordPress sanitized HTML (`get_the_tag_list()`, plugin breadcrumb outputs). |
| **CSS Brace, Parenthesis & Design Token Validation** | Automated parser check via `node -e` against `/assets/css/variables.css` and `/assets/css/articles.css` | **PASS** | 0 unbalanced braces/parentheses; 0 undefined `var(--...)` references; 35/40 template `.kh-article*` classes directly targeted and 5 semantic wrapper modifiers verified. |
| **Unauthorized Framework / Scope Integrity Check** | Workspace file tree scan via `node -e` for `package.json`, `tsconfig.json`, `vite.config.*`, `src/`, `*.ts`/`*.tsx`/`*.jsx` and scope review | **PASS** | 0 prohibited files found; 0 non-blog theme files modified. |
| **PHP Interpreter Syntax Lint (`php -l`)** | Attempted `php` availability check | **NOT TESTED** | `php` binary is not installed in this container (`php: not found`). Must be executed in a PHP 7.4+ / WordPress environment. |
| **WordPress Coding Standards (`phpcs`)** | Environment tool check | **NOT TESTED** | `phpcs` / WPCS is not installed in this container. |
| **Live WordPress Template Rendering (Blog Home, Category, Tag, Author, Date, Search, Pagination, Single Post)** | Requires live WordPress + MySQL runtime | **NOT TESTED** | No WordPress runtime or database in this container. Verify on staging/Local WordPress across all archive types, page 1 & page 2+, password-protected posts, and posts with/without featured images. |
| **SEO Plugin Compatibility Runtime Test (Rank Math, Yoast SEO, AIOSEO, SEOPress, TSF active vs. inactive)** | Requires live WordPress + installed plugins | **NOT TESTED** | Verified statically via `khaghani_has_seo_plugin()` and `breadcrumbs.php` guards; runtime verification needed with each target SEO plugin toggled on and off to confirm zero duplicate tags/schema. |
| **Rich Results / Schema.org Validator** | Requires live rendered HTML / Google Rich Results Test | **NOT TESTED** | JSON-LD structure verified by static code inspection of `khaghani_seo_json_ld_graph()`; live HTML output should be validated against Schema Markup Validator and Google Rich Results Test when no SEO plugin is active. |
| **Browser Visual, Responsive & Accessibility Audit (Desktop/Tablet/Mobile, Keyboard, Screen Reader)** | Requires real browser rendering engine | **NOT TESTED** | No browser rendering environment available (per Absolute No-Preview Policy). Verify in Chrome/Firefox/Safari across 360px, 768px, 1280px+ viewports in RTL mode. |

---

## H. Remaining Issues & Limitations

1. **Runtime Verification Required in Real WordPress Environment:** Because PHP, WordPress, SEO plugins, and a browser are unavailable in this container, `php -l`, live template rendering, plugin toggle testing (Rank Math active vs. inactive), Rich Results JSON-LD validation, and cross-device RTL visual inspection remain to be executed on a real WordPress installation.
2. **Untyped Global Search Fallback (`/search.php:13-20`):** Scoped article search (`?post_type=post`) is fully upgraded, while the untyped global search fallback (`/?s=...` without `post_type`) was intentionally left untouched in this phase because styling it would require editing global theme stylesheets (`assets/css/base.css` or `assets/css/main.css`), which are strictly outside Phase 02's blog-only scope.
3. **Optional Copy-Link / Share Control (`BLOG-04`):** To avoid introducing unnecessary JavaScript into the zero-JS blog architecture without explicit authorization, no JS copy-link/share widget was added. If desired in a future phase, a lightweight progressive-enhancement button can be added cleanly.
4. **WPCS Whitespace/Formatting Convention:** Existing theme files use compact PHP spacing (`defined('ABSPATH')||exit;`). Modified files follow the repository's existing style for minimal diffs; if strict WordPress Coding Standards (`phpcs --standard=WordPress`) formatting is desired later, a dedicated formatting pass can be scheduled separately.

---

## I. Audit Traceability Matrix

Maps every blog, single-article, and blog-SEO finding from `/PHASE-01-PROJECT-TECHNICAL-AUDIT.md` to its implementation and verification status:

| Phase 01 Finding ID | Original Finding Summary | Implemented Correction | Modified / Created Files | Verification Method & Result | Final Status |
| --- | --- | --- | --- | --- | --- |
| **SEO-01** | No standalone SEO metadata, archive canonicals, OG/Twitter tags, or JSON-LD when no SEO plugin is active | Built plugin-aware `/inc/seo-fallback.php` gated by `khaghani_has_seo_plugin()` (Rank Math, Yoast, AIOSEO, SEOPress, TSF) and `khaghani_is_article_blog_view()`; emits meta description, non-singular paginated canonicals, `noindex, follow` on search, OG/Twitter tags, and real-data `@graph` JSON-LD (`BlogPosting`, `Blog`/`CollectionPage` + `ItemList`, `BreadcrumbList`) | `/inc/seo-fallback.php`, `/functions.php` | Static lexical/symbol/escaping audit: **PASS**; Live WP/Rich Results: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-02** | Post navigation, related articles, and comments nested inside `<article>` | Wrapped view in `<div class="kh-article">`, moved breadcrumbs above `<article>`, closed `</article>` after `<footer class="kh-article__footer">`, rendered post nav, related articles, and comments outside `<article>` | `/template-parts/articles/single.php`, `/template-parts/articles/header.php` | Static markup & lexical audit: **PASS**; Browser DOM check: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-03** | Card thumbnails and placeholder SVGs not clickable | Wrapped media in `<a class="kh-article-card__media-link" tabindex="-1" aria-hidden="true">` with `.kh-article-card__category` layered at `z-index: 2` | `/template-parts/articles/card.php`, `/assets/css/articles.css` | Static markup & CSS check: **PASS**; Browser click/a11y check: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-04** | Featured image lacked `sizes` & title alt fallback; cards used `'large'` | Added explicit `sizes` for featured (`large`, 920px) and card/related (`medium_large`) images, title `alt` fallback when attachment alt empty, decorative `alt=""` on linked card thumbnails | `/template-parts/articles/image.php`, `/template-parts/articles/card.php` | Static code audit: **PASS**; Live `srcset`/`sizes` check: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-05** | Author/date descriptions repeated on page 2+; Posts-page rich content crammed into centered intro; bottom copy unstyled | Suppressed `description` on `is_paged()` across all archive types; separated Posts-page native content into `editorial` (page 1 only) and rendered `editorial` + `bottom` inside styled `<section class="kh-articles__editorial">` below the grid | `/inc/articles.php`, `/template-parts/articles/archive.php`, `/template-parts/articles/archive-header.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Live pagination check: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-06** | Paginated fallback breadcrumbs didn't link page 1; unguarded `\RankMath\Helper`; unstyled plugin breadcrumbs | Shared `khaghani_article_breadcrumb_items()` links page 1 on `is_paged()`; added `class_exists('\RankMath\Helper')` guards in `rank-math.php`; added Yoast/AIOSEO/SEOPress support and plugin breadcrumb CSS | `/inc/articles.php`, `/rank-math.php`, `/template-parts/articles/breadcrumbs.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Live plugin test: **NOT TESTED** | **Implemented (Static Verified)** |
| **SEO-07** | Date archive titles retained default WP prefixes | Added `khaghani_article_query_date_parts()` and `khaghani_article_date_label()` formatting clean Persian date titles (`آرشیو مقالات %s`), including `?m=YYYYMMDD` fallback | `/inc/articles.php` | Static code audit: **PASS**; Live date archive check: **NOT TESTED** | **Implemented (Static Verified)** |
| **BLOG-01** | Category filter pills vanished on non-category archives and lost active state on page 2+ | Rendered category pills consistently across blog archives with `.is-active` class on active home/category even on page 2+ while restricting `aria-current="page"` to page 1 | `/template-parts/articles/archive.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Live archive check: **NOT TESTED** | **Implemented (Static Verified)** |
| **BLOG-02** | Related posts disappeared when < 3 same-category posts existed | Built `khaghani_related_articles()` with 3-tier deduplicated fallback (same categories → same tags → latest published unprotected posts) and safe global `$post` restoration | `/inc/articles.php`, `/template-parts/articles/related.php` | Static code audit: **PASS**; Live WP_Query test: **NOT TESTED** | **Implemented (Static Verified)** |
| **BLOG-03** | Card badge contrast, heading styling, excerpt inconsistency, no reading time | Added bordered/shadowed `.kh-article-card__category`, explicit bold title styling, 3-line CSS clamp + `khaghani_article_excerpt(0, 28)`, and deterministic `khaghani_article_reading_time()` | `/inc/articles.php`, `/template-parts/articles/card.php`, `/template-parts/articles/meta.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Browser visual check: **NOT TESTED** | **Implemented (Static Verified)** |
| **BLOG-04** | Author box unlinked; missing comment count & comment styling; single-post prose rhythm | Linked author name + "مشاهده همه مقالات این نویسنده" to `get_author_posts_url()`; added comment count & RTL pagination to `comments.php`; styled comment cards/meta/reply/form and long-form Persian prose (`740px`, `2.05` line-height) | `/template-parts/articles/single.php`, `/template-parts/articles/comments.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Live comments/visual check: **NOT TESTED** | **Implemented (Core Resolved; JS share omitted)** |
| **BLOG-05** | Scoped article search lacked scope banner/reset; untyped `search.php` unstyled | Added active scope banner (`scope_label`) + "جستجو در همه مقالات" reset link (`reset_url`) and array-safe `khaghani_is_article_search()`; untyped global search fallback left untouched due to out-of-scope global CSS | `/inc/articles.php`, `/search.php`, `/template-parts/articles/archive.php`, `/assets/css/articles.css` | Static code & CSS check: **PASS**; Live search test: **NOT TESTED** | **Partially Resolved (Scoped Article Search Complete; Global Search Deferred)** |
| **PERF-01** *(blog subset)* | `articles.css` lacked `file_exists()` guard before `filemtime()` | Added `file_exists()` fallback to theme version and switched condition to `khaghani_is_article_blog_view()` | `/inc/enqueue.php` | Static code audit: **PASS**; Live enqueue check: **NOT TESTED** | **Implemented for Blog Assets (Non-Blog Assets Out of Scope)** |

*Out-of-scope Phase 01 findings (`ABOUT-01`–`ABOUT-06`, `CONTACT-01`–`CONTACT-04`, `TEL-01`–`TEL-05`, `SEC-01`–`SEC-02`, `A11Y-01`, `CSS-01`) were intentionally not touched in this phase.*

---

## J. Final Git Review

- **Git Repository Status:** `git status` returned `fatal: not a git repository (or any of the parent directories): .git` — the workspace container does not contain a `.git` directory, so `git status` and `git diff` could not be executed.
- **Verified File Manifest (Complete Phase 02 Footprint):**
  - **Created (2 files):**
    1. `/inc/seo-fallback.php`
    2. `/PHASE-02-BLOG-IMPLEMENTATION-REPORT.md`
  - **Modified (19 files):**
    1. `/functions.php`
    2. `/inc/articles.php`
    3. `/inc/enqueue.php`
    4. `/rank-math.php`
    5. `/search.php`
    6. `/assets/css/articles.css`
    7. `/template-parts/articles/archive.php`
    8. `/template-parts/articles/archive-header.php`
    9. `/template-parts/articles/breadcrumbs.php`
    10. `/template-parts/articles/card.php`
    11. `/template-parts/articles/comments.php`
    12. `/template-parts/articles/empty.php`
    13. `/template-parts/articles/header.php`
    14. `/template-parts/articles/image.php`
    15. `/template-parts/articles/meta.php`
    16. `/template-parts/articles/pagination.php`
    17. `/template-parts/articles/related.php`
    18. `/template-parts/articles/search-form.php`
    19. `/template-parts/articles/single.php`
  - **Boundary Verification:** Confirmed zero unauthorized framework/preview files (`package.json`, `vite.config.*`, `tsconfig.json`, `src/`, `*.ts`/`*.tsx`/`*.jsx`) and zero modifications to Header, Footer, About Us, Contact Us, Telephone settings, Menus, or WooCommerce files.
