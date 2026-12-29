# PHASE 01 — Project Discovery & Technical Audit

**Theme:** Khaghani Shop (`khaghani-shop`, v1.0.3, `Requires PHP: 7.4`)  
**Audit Date:** 2026-12-29  
**Audit Mode:** Read-only static codebase inspection (no project source files modified)  
**Scope:**
1. Blog Archive & Single Blog Post UX + Technical SEO
2. About Us & Contact Us page designs
3. Centralized WordPress navigation-menu selection setting for multiple labeled telephone numbers

---

## A. Executive Summary

### Overall Project Condition

Khaghani Shop is a well-structured, traditional native WordPress + WooCommerce theme written in clean PHP 7.4+, semantic HTML5, modular CSS3, and vanilla JavaScript (with light jQuery usage in admin metaboxes and WooCommerce product-single interactions). Security fundamentals (nonce verification, capability checks, `wp_kses_post`, `sanitize_*`, prepared `$wpdb` queries, `ABSPATH` guards) are consistently applied across the inspected modules.

All three target areas already have partial or foundational implementations in place—**none require a full rewrite**, and targeted architectural enhancements will deliver all goals while preserving existing storefront, WooCommerce, mega-menu, licensing, and content-management functionality.

### Most Important Verified Findings

1. **Blog & Technical SEO (`BLOG-*`, `SEO-*`):**
   - A modular blog architecture already exists (`home.php`, `single-post.php`, `inc/articles.php`, `template-parts/articles/*`, `assets/css/articles.css`, `rank-math.php`), **but** it relies entirely on Rank Math for meta descriptions, Open Graph/Twitter tags, archive canonicals, and JSON-LD schema (`BlogPosting`, `CollectionPage`, `BreadcrumbList`). When no SEO plugin is active, none of those SEO outputs are generated.
   - Article card media thumbnails are **not linked** (`template-parts/articles/card.php:11-22`), breaking expected card interaction on desktop and mobile.
   - Related posts (`template-parts/articles/related.php:3-15`) have no fallback when a post's category has fewer than 3 sibling posts, and single-post `<article>` wraps peer sections (related posts and comments) inside the `<article>` element (`template-parts/articles/single.php:5,31-35`).
   - Pagination loses active visual state on category pills (`template-parts/articles/archive.php:27,32`), author/date archives still print archive descriptions on page 2+ (`inc/articles.php:88-106`), and untyped/array search queries fall through to an unstyled loop (`search.php:4,14-19`).

2. **About Us & Contact Us Designs (`ABOUT-*`, `CONTACT-*`):**
   - **About Us** (`assets/css/about.css`) diverges from the theme design system (`variables.css`): it defines hardcoded colors (`#2563eb` instead of `#1260D5`, `#777b84` failing WCAG AA contrast on `#f7f8fa`), omits `background: var(--white)` on default `.kh-about-section` (causing alternating sections to blend into `body`'s `#F7F8FA` background), breaks section description styling (`.kh-about-heading > p` does not match the `<div>` wrapper in templates), renders the icon field's raw text/class string directly into a 43px box, and leaves an empty 50% grid track when images are absent.
   - **Contact Us** (`templates/page-contact.php`, `assets/css/contact.css`) is more closely aligned with the palette, **but** leaves native WordPress page content (`.contact-page-content`) completely unstyled, uses `letter-spacing: -1.6px` on Persian H1 typography (breaking cursive shaping), uses micro-sized 10px–12px copy across cards/captions, fails WCAG AA contrast on the final CTA description (`rgba(255,255,255,.75)` on `#1260D5`), repeats a single phone number 4–5 times per viewport, and ignores multi-location data (`khaghani_get_store_locations()`).

3. **Centralized Telephone Menu System (`TEL-*`):**
   - The theme currently stores only a **single** phone string (`khaghani_options['header_1']['phone']`) rendered across header, footer, mobile quick-call bar, Contact page, and single product consultation CTA.
   - Selecting an existing WordPress navigation menu via a `<select>` field in the existing Settings API section (`khaghani_header_1` inside `inc/theme-options/admin.php`) is completely sufficient—no parallel database table or custom post type is needed.
   - **Critical compatibility catch:** `khaghani_content_export()` and `khaghani_content_import()` (`inc/content-admin.php:88-124`) enforce `is_string($value)` on every key in `contact`. Storing an integer `phone_menu_id` inside `khaghani_contact_defaults()` without updating export/import handling would break JSON settings transfer. Additionally, `assets/css/admin-settings.css:24,128` does not currently style `<select>` elements.

---

## B. Architecture Map & Design System Inventory

### 1. Theme Bootstrap & Initialization

| File | Responsibility | Relationships / Hooks |
| --- | --- | --- |
| `/style.css` | Theme header metadata (`Khaghani Shop`, v1.0.3, PHP 7.4+, text domain `khaghani-shop`). Contains no CSS rules. | Enqueued as handle `khaghani-theme` (`inc/enqueue.php:15`). |
| `/functions.php` | Primary bootstrap. Verifies Ed25519 license (`inc/license.php:134`) before loading theme modules; otherwise loads `inc/license-fallback.php` and returns early (`functions.php:4-7`). Also hooks `wp_nav_menu_objects` (`khaghani_remap_legacy_vin_menu_link`) to remap `#vin` links to vehicle archive URL. | Requires all `inc/*.php` modules in order (`functions.php:9-21`). Does **not** require `rank-math.php` (Rank Math autoloads it). |
| `/inc/license.php`, `/inc/license-format.php`, `/inc/license-fallback.php`, `/inc/license-fallback-page.php` | License validation (`khaghani_license_is_valid()`) and safe fallback templates when invalid. | Checked in `functions.php`, `header.php`, `footer.php`, `front-page.php`. Must remain untouched. |
| `/inc/setup.php` | `khaghani_setup()` on `after_setup_theme`: textdomain, `title-tag`, `post-thumbnails`, page `excerpt`, `automatic-feed-links`, `custom-logo`, `html5`, WooCommerce gallery supports, and `register_nav_menus(['primary', 'footer'])`. Disables `woocommerce_sidebar`. | Registers `'primary'` (used in `header-1.php`) and `'footer'` (currently unused). |
| `/inc/enqueue.php` | Asset loading (`khaghani_enqueue()` on `wp_enqueue_scripts`). Chains 9 global stylesheets, conditionally enqueues home, articles, product-single, about, contact, and cart assets, and enqueues 3 global scripts (`main.js`, `header-1.js`, `search.js`) with localized strings. | Depends on `khaghani_is_article_index_request()`, `khaghani_is_article_archive()`, `khaghani_copy()`. |
| `/inc/template-functions.php` | `khaghani_get_current_header()` reads `_khaghani_header` post meta (allowlisted to `header-1`). | Paired with `inc/metaboxes/page-header.php` and `header.php:15`. |

### 2. Core Functional Modules (`inc/`)

| File | Responsibility | Key Functions / Options |
| --- | --- | --- |
| `/inc/articles.php` | Blog URL resolution (`page_for_posts` or `?post_type=post`), 301 redirect from legacy root `?post_type=post` to configured Posts page (`template_redirect`), fallback document title (`document_title_parts`), primary category resolution (Rank Math primary category meta), archive context builder. | `khaghani_articles_page_id()`, `khaghani_articles_url()`, `khaghani_articles_label()`, `khaghani_is_article_index_request()`, `khaghani_is_article_archive()`, `khaghani_article_category()`, `khaghani_article_archive_context()`. |
| `/rank-math.php` | Rank Math theme integration (loaded automatically by Rank Math when active). Normalizes canonical URLs and disables adjacent rel links for fallback blog index / article search; injects blog archive crumb into `rank_math/frontend/breadcrumb/items`. | `khaghani_rank_math_article_canonical()`, `khaghani_rank_math_article_adjacent_links()`, `khaghani_rank_math_article_breadcrumbs()`. |
| `/inc/contact.php` | Contact info defaults, retrieval from `khaghani_options['header_1']`, Persian/Arabic digit normalization for `tel:` links, validated `map_url`, and multi-branch `locations` parser. | `khaghani_contact_defaults()`, `khaghani_get_contact_info()`, `khaghani_get_phone_link()`, `khaghani_get_map_url()`, `khaghani_get_store_locations()`. |
| `/inc/theme-options/admin.php` | Settings API registration (`khaghani_settings` -> `khaghani_options`), admin top-level page (`khaghani-settings`), 6 tabbed panels (`contact`, `home`, `search`, `shared`, `transfer`, `creator`), sanitization (`khaghani_sanitize_options()`), admin asset enqueue. | Includes `sections/header-1.php`, `sections/hero.php`, `sections/search.php`. |
| `/inc/theme-options/sections/header-1.php` | Registers 8 contact fields under `khaghani_header_1`: `phone`, `address`, `locations`, `map_url`, `email`, `hours`, `instagram_url`, `whatsapp_url`. | All save into `khaghani_options[header_1][*]`. |
| `/inc/content.php`, `/inc/content-fields.php`, `/inc/content-admin.php` | Editable theme copy system (page meta `_khaghani_copy_{scope}`, term meta `_khaghani_archive_copy`, shared option `khaghani_shared_copy`) + JSON export/import (`admin_post_khaghani_import_content`). | `khaghani_copy()`, `khaghani_copy_line()`, `khaghani_archive_copy()`, `khaghani_editorial_html()`, `khaghani_page_title()`, `khaghani_page_excerpt()`, `khaghani_native_page_content()`, `khaghani_contact_page_url()`. |
| `/inc/about/settings.php` | Page-scoped About Us metabox (`_khaghani_about`, with read fallback to legacy `khaghani_about_options`) for 8 toggleable sections (`hero`, `story`, `values`, `advantages`, `brands`, `trust`, `faq`, `contact`) with repeater rows and media picker. | `khaghani_about_defaults()`, `khaghani_about_get_options()`, `khaghani_about_sanitize_options()`, `khaghani_about_section_enabled()`. |
| `/inc/navigation/mega-menu.php` | Primary menu tree builder (`primary` location), dynamic vehicle taxonomy injection for `#car-models`, accessible mega-menu panel renderer. | Scoped strictly to `'primary' === $args->theme_location`. |
| `/inc/search.php` | Product search SQL extension (`posts_search`) for SKU, local attributes, and manufacturer taxonomy; REST endpoint `khaghani/v1/product-search`. | Strictly gated to `'product'` post type; does not interfere with post/article search. |
| `/inc/woocommerce/bootstrap.php` | WooCommerce module loader + breadcrumb wrapper preferring `rank_math_get_breadcrumbs()` over `woocommerce_breadcrumb()`. | Independent of blog/about/contact templates. |

### 3. Template Hierarchy & Template Parts

- **Global chrome:** `header.php` (HTML head, skip link, `template-parts/header/header-1.php`, global WC notices) -> `<main id="primary">` -> `footer.php` (`template-parts/footer/footer-1.php` + mobile `.kh-quick-call`).
- **Blog flow:**
  - `front-page.php:3-6` delegates `?post_type=post` to `home.php` when no Posts page is configured.
  - `home.php` -> `template-parts/articles/archive.php`.
  - `archive.php:4-8` delegates `khaghani_is_article_archive()` (category, tag, author, date for `post`) to `template-parts/articles/archive.php`; non-post archives use fallback loop (`archive.php:10-20`).
  - `search.php:4-8` delegates `is_search() && 'post' === get_query_var('post_type')` to `template-parts/articles/archive.php`; `product` search delegates to `template-parts/woocommerce/product-archive.php`; untyped search uses generic loop (`search.php:14-19`).
  - `single-post.php` -> `template-parts/articles/single.php` (composing `header.php`, `breadcrumbs.php`, `meta.php`, `image.php`, `related.php`, `card.php`, `comments.php`).
  - `single.php`, `page.php`, `index.php`, `404.php` serve standard fallback routes.
- **Custom Page Templates:**
  - `templates/page-about.php` (`Template Name: قالب درباره ما`) -> loops over `template-parts/about/{hero,story,values,advantages,brands,trust,faq,contact}.php`.
  - `templates/page-contact.php` (`Template Name: Khaghani Contact`) -> self-contained template (hero, native body content, contact methods grid, final CTA).

### 4. JavaScript Dependencies & Interactions

- `/assets/js/main.js` (global, vanilla JS): Exposes `window.toggleFaq` for homepage FAQ accordions only.
- `/template-parts/components/header-1/header-1.js` (global, vanilla JS): Mobile drawer, focus trap, desktop mega-menu keyboard/hover tabs, store location `<dialog>` with `localStorage` persistence.
- `/assets/js/search.js` (global, vanilla JS): Live product search dropdown via REST API (`/wp-json/khaghani/v1/product-search`).
- `/assets/js/admin-settings.js` (admin settings page, vanilla JS): Client-side tab switching, URL `?section=` sync, invalid-field panel reveal, `_wp_http_referer` preservation.
- `/assets/js/admin-hero.js` (admin settings page, jQuery): Brand checkbox/reorder controls.
- `/assets/js/about.js`: **0-byte empty file**, not enqueued anywhere.
- Inline jQuery in `inc/about/settings.php:77-109`: Admin repeater add/reorder/remove and `wp.media` picker on About page editor.

### 5. Actual Design System Inventory (`assets/css/variables.css`, `reset.css`, `base.css`, `main.css`, `home.css`, `articles.css`)

| Token / System Area | Defined Value / Convention | Source & Usage Notes |
| --- | --- | --- |
| **Brand Primary** | `--primary-blue: #1260D5`, `--primary-dark: #0B397B` | `variables.css:10-11`. Used across header, buttons, links, active tabs, CTAs. (`about.css` erroneously uses `#2563eb` / `#1d4ed8`.) |
| **Brand Accents / Semantic** | `--accent-blue-light: #EBF3FD`, `--success-green: #16A34A`, `--danger-red: #DC2626`, `--warning-amber: #D97706` | `variables.css:12-15`. Vehicle brand badges: `--hyundai-blue: #002C6C`, `--kia-red: #BB162B`, `--ssangyong-navy: #1A2942`. |
| **Neutrals & Surfaces** | `--white: #FFFFFF`, `--bg-light: #F7F8FA`, `--text-dark: #1D2024`, `--text-muted: #64748B`, `--border-color: #E2E8F0`, `--footer-bg: #1D2024` | `variables.css:16-21`. `body` background is `var(--bg-light)` (`base.css:2`). |
| **Typography** | Variable font `Vazirmatn` (`Vazirmatn-VariableFont_wght.woff2` + `.ttf` fallback, weights `100 900`, `font-display: swap`), base `14px` (`main.css:1`), `line-height: 1.6` (`base.css:2`). Weights: `400`, `500`, `600`, `700`, `800` (+ `850`/`900` headings). | `variables.css:1-8,41-46`. RTL body (`direction: rtl` in `reset.css:3`). |
| **Spacing Scale** | `--space-1: 4px`, `--space-2: 8px`, `--space-3: 12px`, `--space-4: 16px`, `--space-5: 20px`, `--space-6: 24px`, `--space-8: 32px` | `variables.css:33-39`. Newer modules (`articles.css`, `home.css`) combine fluid `clamp()` with logical properties (`margin-block`, `padding-inline`). |
| **Container Widths** | `base.css:6` sets `.container` to `max-width: 1280px; padding-inline: 16px`; `main.css:2` overrides `width: min(100% - 32px, 1200px)` (leaving `padding-inline: 16px` active -> `1168px` inner width); `about.css:17` uses `.kh-about-container` (`min(1200px, calc(100% - 36px))` with no padding). | Inconsistency documented as `CSS-01`. |
| **Border Radii** | `--radius-sm: 8px`, `--radius-md: 12px`, `--radius-lg: 18px`, `--radius-xl: 24px` | `variables.css:25-28`. Pills use `100vw` or `999px` / `50px`. |
| **Shadows** | `--shadow-sm: 0 2px 6px rgba(0,0,0,.04)`, `--shadow-md: 0 4px 14px rgba(18,96,213,.08)`, `--shadow-lg: 0 10px 30px rgba(18,96,213,.12)`, `--shadow-sticky: 0 -5px 20px rgba(0,0,0,.06)` | `variables.css:29-32`. |
| **Grid & Breakpoints** | CSS Grid (`repeat(N, minmax(0, 1fr))`). Common breakpoints: `1024px`, `900px`/`950px`, `767px`/`768px`, `680px`/`700px`, `580px`/`600px`, `480px`/`380px`. | `articles.css` uses `900px`, `680px`, `580px`; `about.css` uses `850px`, `480px`; `contact.css` uses `950px`, `700px`, `380px`. |
| **Buttons, Cards, Forms** | Primary buttons: `--primary-blue` bg, `--white` text, `--primary-dark` hover, `min-height: 44px–54px`. Cards: `--white` bg, `1px solid var(--border-color)`, `--radius-lg`, `--shadow-sm` -> `--shadow-md` hover. Inputs: `min-height: 44px`, `1px solid var(--border-color)`, `--radius-sm`/`--radius-md`. | No unified `.kh-btn` or `.kh-card` global class yet; each template scopes its own classes using shared `variables.css` tokens. |
| **RTL Conventions** | `<html dir="rtl">` + `body { direction: rtl }`. Logical properties (`margin-block-*`, `inset-inline-*`, `border-inline-start`) used in `articles.css` and `header-navigation.css`. Phone numbers, emails, SKUs, and copyright use `dir="ltr"` / `<bdi>` (`unicode-bidi: plaintext` in `articles.css:132`). | `about.css` and `contact.css` still contain physical `right`/`left` properties in several places. |
| **Existing Docs vs. Code** | `BLOG-IMPLEMENTATION.md`, `SEO-IMPLEMENTATION.md`, `SEO-CONTENT-INVENTORY.md`, `SEO-RELEASE.md` accurately describe prior phases, **except** `BLOG-IMPLEMENTATION.md:8` implies card images behave like the reference linked media, whereas `template-parts/articles/card.php:11-18` does not link the image; and `SEO-IMPLEMENTATION.md:18` notes `IRR` currency normalization which `SEO-RELEASE.md:19` confirms was later removed from theme code. | Verified directly against repository files. |

---

## C. Findings Register

*Status legend: **[Verified]** = confirmed directly in repository source code. **[Potential]** = requires live WordPress/plugin/browser runtime confirmation.*

### Blog & Technical SEO Findings

| ID | Severity | Location & Symbol | Status | Current Behavior & Problem | Evidence | Recommended Correction |
| --- | --- | --- | --- | --- | --- | --- |
| **SEO-01** | **High** | `/header.php:4-8`, `/inc/articles.php`, `/rank-math.php` | **[Verified]** | **No standalone SEO metadata or structured data fallback when no SEO plugin is active.** The theme outputs zero `<meta name="description">`, zero Open Graph/Twitter tags, zero `BlogPosting` JSON-LD, zero `CollectionPage`/`Blog` JSON-LD, zero `BreadcrumbList` JSON-LD, and zero canonical tags on blog/category/tag/author/date/paginated archives when Rank Math / Yoast / AIOSEO / SEOPress are inactive. | `header.php:7` only runs `wp_head()`. `grep` for `ld+json`, `og:`, `meta name="description"` returned zero matches across all theme PHP files. WordPress core only emits `rel="canonical"` on singular pages (`rel_canonical()`). | Add a dedicated, lightweight SEO fallback module (`inc/seo-fallback.php` or inside `inc/articles.php`) gated behind an SEO-plugin detection helper (`khaghani_has_seo_plugin()` checking Rank Math, Yoast, AIOSEO, SEOPress, The SEO Framework). When no SEO plugin is active, emit clean meta descriptions (from real excerpt/term description/content), self-referencing paginated canonicals, `noindex, follow` on article search, Open Graph & Twitter tags, and valid JSON-LD (`BlogPosting`, `CollectionPage`, `BreadcrumbList`) strictly from real WordPress data—never invented fields. |
| **SEO-02** | **High** | `/template-parts/articles/single.php:5,31-35` | **[Verified]** | **Unrelated peer sections nested inside `<article>`.** Related posts (`<section class="kh-article__related">`), post navigation (`the_post_navigation()`), and comments (`<section id="comments">`) are placed *inside* `<article id="post-...">`. Semantically, related posts and sibling navigation are not part of the article's own syndicatable body. | `single.php:5` opens `<article>`, lines `25-33` render `the_post_navigation()`, `related.php`, and `comments.php`, and line `35` closes `</article>`. | Close `</article>` after the article's own footer (tags + author box), and render post navigation, related posts, and comments as sibling sections inside `.kh-article` / `<main>`. |
| **SEO-03** | **High** | `/template-parts/articles/card.php:11-22` | **[Verified]** | **Article card thumbnail / fallback area is not clickable.** Clicking the 16:9 image or fallback SVG on archive, search, or related cards does nothing because there is no `<a>` wrapper around the media. | `card.php:11-18` prints `image.php` or `<svg>` directly inside `<div class="kh-article-card__media">`, with only the category pill (`card.php:20`) linked inside media. | Wrap the thumbnail/fallback in `<a class="kh-article-card__media-link" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">` (avoiding duplicate screen-reader link announcements alongside the heading link) while keeping `.kh-article-card__category` positioned above it (`z-index: 1`). |
| **SEO-04** | **Medium** | `/template-parts/articles/image.php:10-15` | **[Verified]** | **Suboptimal responsive image sizing (`sizes` omitted on single-post featured image; `'large'` requested for all small cards).** On single posts (`featured => true`), `image.php:10` skips `sizes`, defaulting to WP's `100vw`/`1024px` instead of `.kh-article`'s `920px` width. On cards/related posts, requesting `'medium_large'` (768px) or `'large'` with exact `sizes` ensures responsive selection, while `alt` relies solely on attachment meta. | `image.php:10-15`: `if(empty($args['featured'])){ ... } the_post_thumbnail('large',$attributes);` | Add explicit `sizes` for featured images (`(max-width: 960px) calc(100vw - 32px), 920px`), ensure `medium_large` is used for archive/related cards (with `srcset` intact), and keep `loading="eager"` + `fetchpriority="high"` strictly on the LCP hero/first card image. |
| **SEO-05** | **Medium** | `/inc/articles.php:82,88-106`, `/template-parts/articles/archive-header.php:5-8`, `/template-parts/articles/archive.php:48` | **[Verified]** | **Inconsistent pagination deduplication & awkward archive intro/bottom markup.** (1) Author and date archives do not route through `khaghani_archive_copy()`, so their descriptions still print on page 2+. (2) On `is_home()`, full `post_content` of the Posts page is dumped into the centered `<header class="kh-articles__intro">` (`text-align: center`, muted color), distorting rich editorial blocks. (3) Bottom archive SEO copy (`archive.php:48`) reuses `.kh-articles__description` (`max-width: 64ch`, centered, muted, 10px top margin) with no prose styling or section separation. | `inc/articles.php:82` passes `khaghani_native_page_content($page_id)` into `description`. Lines `88-106` set `$description=get_the_archive_description()` without `is_paged()` suppression. `archive.php:48` uses `class="kh-articles__description"`. | Suppress `description` on `is_paged()` across **all** article archive types (including author/date). Keep `<header class="kh-articles__intro">` focused on eyebrow, H1, and concise intro/excerpt; move long-form `bottom` (and rich Posts-page body if present) into a properly styled `.kh-articles__editorial` section below the grid with full prose/heading/list styling. |
| **SEO-06** | **Medium** | `/rank-math.php:53-83`, `/template-parts/articles/breadcrumbs.php:32-38` | **[Verified]** | **Breadcrumb edge cases:** (1) In fallback `breadcrumbs.php:35-36`, on paginated archives (`is_paged()`), the archive title `<li>` is unlinked text instead of a link back to page 1. (2) `rank-math.php:66,79` calls `\RankMath\Helper::get_settings()` without a `class_exists('\RankMath\Helper')` guard. (3) Rank Math breadcrumb output in `breadcrumbs.php:8` is unstyled for separators/spacing beyond basic link color. | `breadcrumbs.php:35`: `<li<?php if(!is_paged())echo ' aria-current="page"'; ?>><bdi>...</bdi></li>`. `rank-math.php:66,79`. | On paginated fallback breadcrumbs, link the archive title back to page 1 (`get_pagenum_link(1)` / term link / `khaghani_articles_url()`). Guard `\RankMath\Helper` with `class_exists()`. Ensure consistent breadcrumb typography/wrapping for both Rank Math and fallback navs. |
| **BLOG-01** | **Medium** | `/template-parts/articles/archive.php:5,27,32` | **[Verified]** | **Category filter pills vanish on tag/author/date/search archives and lose active state on page 2+.** `$categories` is empty unless `is_home() || is_category()`, and `aria-current="page"` is omitted when `is_paged()` is true with no `.is-active` class fallback. | `archive.php:5,27,32`: `if(is_home()&&!is_paged())echo ' aria-current="page"';` | Show category pills consistently across blog archives (or keep clean active styling with `.is-active` on paginated pages of the active category / main blog while keeping `aria-current="page"` only on page 1). |
| **BLOG-02** | **Medium** | `/template-parts/articles/related.php:3-16` | **[Verified]** | **Related posts disappear if same-category posts are absent or fewer than 3.** Query restricts strictly to `category__in` with no fallback to tag-matched or recent posts, and aborts completely if `article_related_title` is empty. | `related.php:5-16`: `if(!$categories||$related_title==='')return;` | Fall back to tag-matched posts and then latest published posts (excluding current post, `has_password => false`) to consistently populate up to 3 related articles for stronger internal linking. |
| **BLOG-03** | **Medium** | `/template-parts/articles/card.php:19-27`, `/assets/css/articles.css:115-134` | **[Verified]** | **Card visual hierarchy & consistency gaps.** Category badge (`background: var(--white)`) has no border or shadow over bright thumbnails; card titles lack explicit weight/color styling; excerpts rely solely on `wp_trim_words(..., 26)` causing inconsistent card heights; no estimated reading time indicator. | `articles.css:115-134`, `card.php:7,19-27`. | Add subtle border/shadow to `.kh-article-card__category`, style card heading weight/color/hover explicitly, clamp excerpt cleanly (`-webkit-line-clamp: 3`), and optionally add deterministic word-count reading time (`khaghani_article_reading_time()`). |
| **BLOG-04** | **Medium** | `/template-parts/articles/single.php:18-23`, `/template-parts/articles/comments.php:5-12`, `/assets/css/articles.css:158-209` | **[Verified]** | **Single-post reading UX & comment styling incomplete.** Author box does not link to the author's archive; no copy-link/share utility; comments heading omits comment count and `.comment-meta` / `.comment-reply-link` / `.comment-form-cookies-consent` have minimal styling; Gutenberg tables/quotes/callouts can be refined for Persian long-form readability. | `single.php:18-23`, `comments.php:6-11`, `articles.css:199-209`. | Link author name in `.kh-article__author` to `get_author_posts_url()`, show comment count in `#kh-comments-title`, complete `.kh-article__comments` styling, and enhance single-article header, metadata bar (with reading time), and prose rhythm. |
| **BLOG-05** | **Medium** | `/search.php:4,14-19`, `/template-parts/articles/archive.php:21`, `/template-parts/articles/search-form.php:5-7` | **[Verified]** | **Scoped article search lacks scope indicator/reset, and untyped `search.php` fallback is unstyled.** Searching from a category/author archive silently carries hidden scope inputs without showing what scope is active or letting the user expand to all articles. Untyped searches (`/?s=...`) render bare `<article>` tags with no CSS spacing/cards. | `search-form.php:5-7`, `search.php:4,14-19`. | Display active search scope chip + "جستجو در همه مقالات" reset link on scoped article searches; apply lightweight card/list spacing to the generic `search.php` fallback without affecting WooCommerce product search. |
| **SEO-07** | **Low** | `/inc/articles.php:93,108` | **[Verified]** | **Date archive titles include WordPress default prefixes.** `get_the_archive_title()` outputs `"ماه: ..."` / `"سال: ..."` depending on WP Persian localization, stripped of HTML spans. | `inc/articles.php:93`. | Format year/month/day date archive titles cleanly in Persian (e.g., `آرشیو مقالات %s`) inside `khaghani_article_archive_context()`. |

### About Us & Contact Us Findings

| ID | Severity | Location & Symbol | Status | Current Behavior & Problem | Evidence | Recommended Correction |
| --- | --- | --- | --- | --- | --- | --- |
| **ABOUT-01** | **High** | `/assets/css/about.css:1-8,17-20,28-29,41,56-60` | **[Verified]** | **Design-system token drift & broken alternating section contrast.** `about.css` redefines hardcoded tokens (`--about-blue: #2563eb`, hover `#1d4ed8`, `--about-muted: #777b84`, `--about-border: #ededed`, `--about-radius: 15px`) instead of `variables.css` (`#1260D5`, `#0B397B`, `#64748B`, `#E2E8F0`). Worse, `.kh-about-section` sets no background color, so because `body` is `var(--bg-light)` (`#F7F8FA`), both `.kh-about-section` and `.kh-about-section.kh-about-soft` render `#F7F8FA` with zero visual separation! | `about.css:2-8,18-19`; `base.css:2` (`body{background:var(--bg-light)}`); `variables.css:10-19`. | Map all colors, radii, shadows, and container gutters directly to `variables.css` tokens (`--primary-blue`, `--primary-dark`, `--accent-blue-light`, `--text-dark`, `--text-muted`, `--border-color`, `--white`, `--bg-light`). Explicitly set `background: var(--white)` on default `.kh-about-section` and `background: var(--bg-light)` on `.kh-about-soft`. |
| **ABOUT-02** | **High** | `/assets/css/about.css:25,32,43,50,54`, `/template-parts/about/{values,advantages,brands,trust}.php:5` | **[Verified]** | **Broken CSS selector for section descriptions + undersized/low-contrast typography.** Templates wrap `khaghani_editorial_html($o['description'])` in a `<div>`, so `.kh-about-heading > p` (`about.css:25`) never matches! Additionally, body/card copy is 12px–13px and `#777b84` on `#f7f8fa` falls below WCAG AA 4.5:1 contrast (~4.0:1). | `template-parts/about/values.php:5`: `<div class="kh-about-heading">...<div><?php echo khaghani_editorial_html(...); ?></div></div>`; `about.css:25,32,43,54`. | Change selector to `.kh-about-heading p` / `.kh-about-heading__desc`, elevate body/card font sizes to readable Persian scales (`14px`–`15px` body, `13.5px`–`14px` card/FAQ text, `1.9`–`2.0` line-height), and use `--text-muted` (`#64748B`, ~4.6:1 on white) or `#475569` on tinted backgrounds. |
| **ABOUT-03** | **High** | `/inc/about/settings.php:177,178,180`, `/template-parts/about/{values,advantages,trust}.php:9` | **[Verified]** | **Icon field prints CSS class names as literal text inside a 43x43 box.** Admin label invites "نام آیکون یا کلاس" ("Icon name or class"), yet templates render `esc_html($item['icon'])` as visible text inside `<span class="kh-about-card-icon">`. Entering `dashicons-shield` prints literal text overflowing the icon badge. | `inc/about/settings.php:177`: `'icon'=>'نام آیکون یا کلاس'`; `template-parts/about/values.php:9`: `<?php echo esc_html($item['icon']); ?>`. | Support safe Dashicons/class rendering (allowlisted `dashicons-*` class rendered on `<span class="dashicons ...">`) **or** short symbol/emoji text (<= 4 graphemes) plus clean built-in inline SVG fallback icons when an unrecognized/empty value is set, while clarifying the admin field description. |
| **ABOUT-04** | **Medium** | `/template-parts/about/hero.php:10,17`, `/template-parts/about/story.php:7,13`, `/assets/css/about.css:21,31` | **[Verified]** | **Unbalanced 2-column grid when images are omitted.** Neither Hero nor Story adds a `--no-image` modifier class when featured image or story image is absent, leaving half the desktop width empty. | `hero.php:10,17`, `story.php:7,13`, `about.css:21,31`. | Add `.kh-about-hero-inner--no-image` and `.kh-about-story--no-image` single-column modifier classes matching the `page-contact.php:32` pattern. |
| **ABOUT-05** | **Medium** | `/inc/about/settings.php:17-28,215-222`, `/templates/page-about.php:9,14-17` | **[Verified]** | **Story visibility edge case & unstyled fallback blocks.** (1) `khaghani_about_section_enabled('story')` ignores native `post_content`, causing pages with native content but empty story meta fields to dump unstyled HTML via `page-about.php:16`. (2) `khaghani_about_get_options()` blanks out string defaults at lines 22–24 so `khaghani_about_defaults()` Persian labels are never used. (3) Disabled-hero `<h1>` at `page-about.php:9` has no section padding or typography styles. | `inc/about/settings.php:22-24,215-222`; `templates/page-about.php:9,14-17`. | Check native `post_content` inside `khaghani_about_section_enabled('story')` (preserving editor control), wrap fallback `<h1>`/content in proper `.kh-about-section` + `.kh-about-richtext`, and document/preserve intentional empty-string default policy without breaking existing saved pages. |
| **ABOUT-06** | **Low** | `/assets/css/about.css:28,46,50-53,59`, `/assets/js/about.js` | **[Verified]** | **Physical RTL properties, FAQ summary text overlap risk, `!important` overrides, and dead 0-byte JS file.** `border-right` (`about.css:46`) and `left: 0` (`about.css:52`) are physical; `.kh-about-faq-item summary` has no `padding-inline-end` to clear the `+`/`−` pseudo-element; `/assets/js/about.js` is 0 bytes and unused. | `about.css:28,46,50-53,59`; `/assets/js/about.js` (0 bytes). | Replace physical directional rules with logical CSS (`border-inline-start`, `inset-inline-end`), add `padding-inline-end: 32px` on FAQ `<summary>`, eliminate `!important` by proper selector specificity, and leave or remove dead `/assets/js/about.js` only if authorized. |
| **CONTACT-01** | **High** | `/templates/page-contact.php:9-18,46-66,102-162,180-183` | **[Verified]** | **Single-phone limitation, repeated CTA duplication, and ignored multi-branch `locations`.** Page renders only `$contact['phone']` (repeated 4 times on the page + mobile quick-call bar) and `$contact['address']`, completely ignoring `khaghani_get_store_locations()` and having no multi-telephone menu display. | `templates/page-contact.php:9-18,47-65,104-116,146-149,180-183`. | Integrate the centralized Telephone Menu component cleanly on the Contact page (dedicated multi-phone directory card/section with fallback to single `$contact['phone']`) and render `khaghani_get_store_locations()` when multiple branches are configured (preserving single-address fallback). |
| **CONTACT-02** | **High** | `/templates/page-contact.php:90`, `/assets/css/contact.css` | **[Verified]** | **Native WordPress page content (`.contact-page-content`) has zero CSS styling.** Any text, headings, contact form shortcode, or map embed added in the Contact page editor renders directly against `body`'s `#F7F8FA` background with no padding, typography, or container card styling. | `templates/page-contact.php:90`; `contact.css` has zero `.contact-page-content` rules. | Wrap native page content in a proper `<section class="contact-content">` with responsive vertical padding, clean surface framing, prose typography, and styled form controls compatible with standard WordPress/plugin forms. |
| **CONTACT-03** | **High** | `/assets/css/contact.css:2,14,28,39,47,50,55-56,64,71-73,96,100,104,110` | **[Verified]** | **Persian typography defects, WCAG contrast failure, and misleading card hover states.** (1) `letter-spacing: -1.6px` on Persian H1 (`contact.css:14`) breaks cursive glyph joining. (2) Micro-sized 10px–12px text across labels/descriptions/captions fails mobile readability. (3) `rgba(255,255,255,.75)` on `#1260D5` (`contact.css:71,73`) has ~3.6:1 contrast (fails WCAG AA 4.5:1). (4) Non-interactive `<div>` cards (`contact-method-hours`, `contact-method-address`) lift on hover (`contact.css:50`), falsely suggesting the whole card is a link. (5) Dead `.contact-method-telegram` rule (`contact.css:64`). | `assets/css/contact.css:14,28,39,50,55,64,71,73,96,104,110`. | Remove negative `letter-spacing` on Persian headings (`letter-spacing: 0` or `normal`), raise minimum readable body/meta text to `13px`–`15px` (captions `>= 12px`), raise dark-banner text contrast to `rgba(255,255,255,.92)`+, restrict hover-lift to interactive `a.contact-method-card`, use `overflow-x: clip`, and remove unused `.contact-method-telegram`. |
| **CONTACT-04** | **Medium** | `/templates/page-contact.php:25,68-84`, `/templates/page-about.php` | **[Verified]** | **Missing breadcrumbs on About & Contact pages; Contact hero image missing `sizes`.** Neither page renders breadcrumbs (unlike Blog and WooCommerce templates), and `page-contact.php:25` calls `get_the_post_thumbnail(..., 'large', ...)` without an explicit `sizes` attribute. | `templates/page-contact.php:25`, `templates/page-about.php`. | Add explicit `sizes` to Contact and About hero images; optionally render lightweight consistent breadcrumbs (preferring Rank Math/Yoast when active, or theme fallback) at the top of About & Contact pages. |

### Telephone Menu & Theme Settings Findings

| ID | Severity | Location & Symbol | Status | Current Behavior & Problem | Evidence | Recommended Correction |
| --- | --- | --- | --- | --- | --- | --- |
| **TEL-01** | **High** | `/inc/contact.php`, `/inc/theme-options/sections/header-1.php`, `/inc/theme-options/admin.php` | **[Verified]** | **No centralized WordPress menu selector for labeled telephone numbers.** Only a single scalar `phone` field exists in `khaghani_options['header_1']['phone']`. Admins cannot manage multiple labeled numbers (e.g., دفتر مرکزی, مدیر فروش, پشتیبانی) natively via Appearance -> Menus. | `inc/contact.php:4-15`; `inc/theme-options/sections/header-1.php:5-29`; `inc/theme-options/admin.php:49-59`. | Add a `phone_menu` setting (integer WP nav menu term ID, default `0`) to the existing `khaghani_header_1` settings section in `inc/theme-options/sections/header-1.php` using `wp_get_nav_menus()`, sanitize in `khaghani_sanitize_options()`, and create reusable data + render helpers (`khaghani_get_telephone_menu_items()`, `khaghani_render_telephone_list()`). |
| **TEL-02** | **High** | `/inc/content-admin.php:88-124` | **[Verified]** | **JSON export/import strictly requires every `contact` value to be a `string`.** Line 110 rejects the entire import (`new WP_Error('format')`) if any entry in `contact` is not a `string`. Storing an integer `phone_menu` inside `khaghani_contact_defaults()` would break round-trip export/import AND leak site-specific term IDs into portable JSON exports. | `inc/content-admin.php:98,108-111`: `'contact'=>array_intersect_key(...khaghani_contact_defaults())`; `foreach($data[$key] as $value)if(!is_string($value))return new WP_Error('format');`. | Store `phone_menu` as a top-level or dedicated option key (e.g., `khaghani_options['contact']['phone_menu']` or `khaghani_options['header_1']['phone_menu']` excluded from `khaghani_contact_defaults()`), or explicitly map `phone_menu` by **menu slug** (string) in `khaghani_content_export()` / `khaghani_content_import()` (resolving gracefully to `0` if that menu slug does not exist on the destination site). |
| **TEL-03** | **High** | `/template-parts/footer/footer-1.php:80-83`, `/templates/page-contact.php:104-116` | **[Verified]** | **Footer & Contact page hardcode a single `tel:` link.** Neither consumes a multi-item telephone menu, and no reusable phone-list component or CSS styling exists for rendering multiple labeled phone links cleanly in RTL with `dir="ltr"` numbers. | `template-parts/footer/footer-1.php:80-83`; `templates/page-contact.php:104-116`. | Render the reusable telephone list component in Footer Col 2 (`footer-1.php`) and Contact page (`page-contact.php`)—with automatic fallback to legacy `$contact['phone']` if no telephone menu is selected or the selected menu has no valid items. Keep header `.call-btn`, mobile `.kh-quick-call`, and single-product `.kh-consult` working seamlessly with primary/fallback phone resolution. |
| **TEL-04** | **Medium** | `/assets/css/admin-settings.css:24,128` | **[Verified]** | **Admin theme settings stylesheet does not style `<select>` controls.** `.kh-settings` resets font/height/borders on `input` and `textarea`, omitting `select`. | `assets/css/admin-settings.css:24` (`:is(button, input, textarea)`); line `128` (`:is(input[type="text"], ..., textarea)`). | Add `select` to both selectors in `assets/css/admin-settings.css` so the new menu dropdown integrates seamlessly into the RTL settings panel. |
| **TEL-05** | **Medium** | `/inc/setup.php:15-18` | **[Verified]** | **Registered `'footer'` nav menu location is never rendered anywhere.** `khaghani_setup()` registers `'footer' => 'منوی فوتر'`, which appears in Appearance -> Menus -> Manage Locations, but `footer-1.php` never calls `wp_nav_menu(['theme_location' => 'footer'])`. | `inc/setup.php:17`; `grep` for `'footer'` confirms zero `wp_nav_menu` calls using it. | Keep `'footer'` registered for backward compatibility (do not repurpose it for telephones, since the requirement specifies selecting a dedicated WordPress menu from Theme Settings). Flag in Open Questions whether `'footer'` should remain untouched in this phase. |

### Security, Performance, Accessibility & CSS Architecture Findings

| ID | Severity | Location & Symbol | Status | Current Behavior & Problem | Evidence | Recommended Correction |
| --- | --- | --- | --- | --- | --- | --- |
| **SEC-01** | **Medium** | `/inc/theme-options/admin.php:53,57,58` | **[Verified]** | **Social & map URLs do not restrict protocol to `http`/`https` at save time.** `esc_url_raw()` permits `ftp:`, `mailto:`, `tel:`, etc. Only `khaghani_get_map_url()` validates `http`/`https` on output; `instagram_url` and `whatsapp_url` are not scheme-restricted. | `inc/theme-options/admin.php:53,57,58`; `inc/contact.php:38`. | Pass `['http', 'https']` as the second argument to `esc_url_raw()` for `map_url`, `instagram_url`, and `whatsapp_url` (and validate `tel:` strictly with `esc_url(..., ['tel'])` for telephone menu links). |
| **SEC-02** | **Low** | `/inc/content.php:155-159` | **[Verified]** | **`khaghani_copy_line()` interpolates `$tag` and `$attributes` directly into `printf`.** Safe today because all call sites pass hardcoded literals, but lacks defense-in-depth `tag_escape()`. | `inc/content.php:158`: `printf('<%1$s%2$s>%3$s</%1$s>', $tag,$attributes,esc_html($value));`. | Sanitize `$tag` with `tag_escape($tag)` (no behavior change for valid callers). |
| **A11Y-01** | **Medium** | `/assets/css/reset.css:11`, `/template-parts/footer/footer-1.php:36,44-45,72,81,86,91,147` | **[Verified]** | **Global `outline: none` in `reset.css` removes keyboard focus indicators; footer has inline styles and decorative SVGs missing `aria-hidden="true"`.** Footer links, 404 links, and generic controls have no `:focus-visible` rule. Footer contains 3 inline `style=""` attributes and 5 SVGs without `aria-hidden="true"`. | `reset.css:11`; `footer-1.php:36,44-45,72,81,86,91,147`. | Add a global `:is(a, button, input, select, textarea, summary):focus-visible` rule in `base.css`, add `aria-hidden="true"` to decorative footer SVGs, and move footer inline styles into `main.css`. |
| **PERF-01** | **Medium** | `/inc/enqueue.php:27-39,45,66-72` | **[Verified]** | **Minor asset loading & `filemtime()` hardening issues.** (1) `assets/js/main.js` (home FAQ toggle only) loads on every page. (2) `filemtime()` is called without `file_exists()` guard on conditional CSS/JS files (unlike lines 23 & 76). (3) `assets/css/main.css` carries unused legacy sections alongside active footer/grid rules. | `inc/enqueue.php:27-39,45,66-72`; `assets/js/main.js:1-27`. | Conditionally enqueue `main.js` only on `$is_storefront_home` (verify no other template calls `toggleFaq`), and extract a tiny `khaghani_asset_version($relative_path)` helper with `file_exists()` fallback to theme version. |
| **CSS-01** | **Low** | `/assets/css/base.css:6`, `/assets/css/main.css:2`, `/assets/css/about.css:17` | **[Verified]** | **Conflicting `.container` gutter rules across base, main, and about CSS.** `main.css:2` sets `width: min(100% - 32px, 1200px)` on top of `base.css:6`'s `padding-inline: 16px`, creating 32px mobile side gutters (`1168px` inner desktop width), while `.kh-about-container` uses `min(1200px, calc(100% - 36px))` with `0` padding (`1200px` inner width). | `base.css:6`, `main.css:2`, `about.css:17`. | Unify About page to use standard `.container` (matching Contact, Blog, Header, and Footer) so horizontal alignment is identical across the entire site. |
| **POT-01** | **Medium** | Live WordPress DB / Rank Math / Gutenberg blocks | **[Potential]** | **Runtime plugin & content interactions require live WordPress verification.** Real posts with Gutenberg blocks (columns, tables, galleries, embeds), Rank Math active vs. inactive states, and existing saved `_khaghani_about` / `khaghani_options` database records could not be executed in this container (`php: not found`). | Container check confirmed Node.js only; no PHP/MySQL/WordPress runtime. | Verify all stages on Local/staging WordPress with Rank Math enabled, Rank Math disabled, populated multi-page blog, and existing saved page meta. |

---

## D. Requirement Coverage Matrix

| Requirement | Current Status | Relevant Files | Recommended Action |
| --- | --- | --- | --- |
| **Blog Archive** | **Partially Implemented** (functional templates + CSS exist; UX & edge-case gaps remain) | `home.php`, `front-page.php`, `archive.php`, `search.php`, `inc/articles.php`, `template-parts/articles/{archive,archive-header,breadcrumbs,card,empty,image,meta,pagination,search-form}.php`, `assets/css/articles.css` | Link card media thumbnails; clamp excerpts; add reading time; fix paginated category active state & category nav visibility; deduplicate author/date archive descriptions on page 2+; separate rich bottom/editorial copy from centered intro header; add search scope reset chip & style untyped `search.php` fallback. |
| **Single Post** | **Partially Implemented** (clean base layout; semantic & UX polish needed) | `single-post.php`, `inc/articles.php`, `template-parts/articles/{single,header,meta,image,breadcrumbs,related,card,comments}.php`, `assets/css/articles.css` | Move post navigation, related posts, and comments outside `<article>`; add reading time & copy-link utility; link author box to author archive; add tag/recent fallback to related posts; add featured-image `sizes`; add comment count & complete comment styling. |
| **Technical SEO** | **Plugin-Dependent** (Rank Math integration works; zero standalone fallback when no SEO plugin active) | `rank-math.php`, `inc/articles.php`, `header.php`, `template-parts/articles/{breadcrumbs,archive-header,image,single}.php`, `inc/enqueue.php` | Add plugin-aware SEO fallback module (`khaghani_has_seo_plugin()`) emitting meta descriptions, paginated canonicals, `noindex` on search, OG/Twitter tags, and real-data `BlogPosting` / `CollectionPage` / `BreadcrumbList` JSON-LD **only** when no SEO plugin is active; harden `rank-math.php` (`class_exists`) and fix paginated breadcrumb links. |
| **About Page** | **Implemented with Design-System Drift & Bugs** (8-section template + metabox exist; CSS diverges from tokens and has contrast/layout defects) | `templates/page-about.php`, `template-parts/about/{hero,story,values,advantages,brands,trust,faq,contact}.php`, `inc/about/settings.php`, `assets/css/about.css` | Re-align `about.css` to `variables.css` tokens & standard `.container`; fix alternating section backgrounds (`--white` vs `--bg-light`); fix `.kh-about-heading` description selector & WCAG AA contrast; fix icon rendering (Dashicons/SVG/symbol); add `--no-image` single-column modifiers; fix story-section native content check & logical RTL FAQ spacing. |
| **Contact Page** | **Partially Implemented** (branded layout exists; typography, contrast, native content, multi-phone & multi-branch gaps) | `templates/page-contact.php`, `assets/css/contact.css`, `inc/contact.php`, `inc/content-fields.php` | Remove `-1.6px` Persian H1 letter-spacing; upgrade micro-sized 10px–12px copy & fix final-CTA WCAG contrast; style `.contact-page-content`; integrate reusable Telephone Menu list & `khaghani_get_store_locations()`; restrict hover-lift to interactive cards; add explicit hero image `sizes` and breadcrumbs. |
| **Telephone Menu** | **Missing** (single scalar phone field only) | `inc/contact.php`, `inc/setup.php`, `template-parts/footer/footer-1.php`, `templates/page-contact.php`, `template-parts/header/header-1.php`, `template-parts/components/product-single/product-single.php` | Build native WP menu-based telephone resolver (`khaghani_get_telephone_menu_items()`) with strict `tel:` validation, Persian-to-ASCII digit normalization, and legacy single-phone fallback; create reusable `template-parts/components/phone-list.php` + scoped styles; render in Footer, Contact page, and optional designated locations. |
| **Theme Settings** | **Implemented & Extensible** (native Settings API with 6-tab RTL admin UI; missing menu selector & `<select>` CSS) | `inc/theme-options/admin.php`, `inc/theme-options/sections/header-1.php`, `inc/content-admin.php`, `assets/css/admin-settings.css` | Add WordPress menu `<select>` field (`phone_menu`) to `khaghani_header_1` contact panel with link to `nav-menus.php`; sanitize via `wp_get_nav_menu_object()`; style `select` in `admin-settings.css`; ensure JSON export/import (`inc/content-admin.php`) handles `phone_menu` safely by slug without breaking string validation. |

---

## E. Implementation Architecture

### Principle: Minimal, Maintainable, Native WordPress Architecture

No frameworks, build systems, custom database tables, or third-party dependencies are required. All improvements extend existing modules, preserve `khaghani_license_is_valid()` behavior, preserve WooCommerce templates/hooks, and preserve backward compatibility with existing saved options and page meta.

### 1. Centralized Telephone Menu System (Smallest Maintainable Design)

**Why a WordPress Menu setting is sufficient:**
- WordPress already provides an admin UI for creating, labeling, reordering, and editing `tel:` links under **Appearance -> Menus** (`nav-menus.php`) using Custom Links (e.g., Navigation Label: `دفتر مرکزی`, URL: `tel:03132221111`).
- Storing only the selected menu's term ID (`absint`) in `khaghani_options` avoids duplicating menu storage, avoids custom repeaters, and automatically reflects edits made in Appearance -> Menus across all locations.

**Data & Settings Architecture:**
- **Storage:** Add `'phone_menu'` (integer menu term ID, default `0`) inside `khaghani_options['header_1']` — or a sibling key `khaghani_options['phone_menu']` — **recommendation:** store at `khaghani_options['header_1']['phone_menu']` while keeping `khaghani_contact_defaults()` backward-compatible for string fields, OR update `inc/content-admin.php` cleanly:
  - In `inc/content-admin.php`: keep `contact` export strictly string-only via `khaghani_contact_defaults()` (which remains string fields only), and export optional `'phone_menu_slug' => $menu ? $menu->slug : ''` (only when exporting, and accept it optionally during import so older v1 JSON backups still import cleanly!).
- **Settings UI (`inc/theme-options/sections/header-1.php`):**
  - Register field `khaghani_header_1_phone_menu` ("منوی شماره‌های تماس") inside section `khaghani_header_1` right after `khaghani_header_1_phone`.
  - Populate `<select name="khaghani_options[header_1][phone_menu]">` using `wp_get_nav_menus(['orderby' => 'name'])` with a default option `"— استفاده از شماره تماس تکی بالا —"` (`value="0"`).
  - Include a helper description linking to `admin_url('nav-menus.php')` explaining how to add Custom Links with `tel:` URLs (e.g., `دفتر مرکزی` -> `tel:031xxxxxxx`).
- **Sanitization (`inc/theme-options/admin.php`):**
  - Validate `$menu_id = absint($header['phone_menu'] ?? 0);` and verify `wp_get_nav_menu_object($menu_id) instanceof WP_Term ? $menu_id : 0`.
- **Safe Extraction & Normalization (`inc/contact.php`):**
  - `khaghani_get_telephone_menu_id()`: returns validated menu ID (`0` if unset/deleted).
  - `khaghani_parse_telephone_item($label, $url)`:
    - Accepts ONLY `tel:` URLs (case-insensitive `preg_match('/^\s*tel:(.+)$/i', trim($url), $m)`). Rejects `javascript:`, `data:`, `http:`, empty, or non-phone items safely (skipping them rather than outputting broken/unsafe links).
    - Normalizes Persian/Arabic numerals in the `tel:` payload using existing `khaghani_get_phone_link($m[1])`. Rejects entries with fewer than 3 dialable digits.
    - Extracts a clean human-readable `display_number` from `trim($m[1])` (decoding any percent-encoding safely) and checks whether `$label` already contains the number so it isn't printed twice.
    - Returns `['label' => $clean_label, 'number' => $display_number, 'tel' => $normalized_digits, 'href' => 'tel:' . $normalized_digits]`.
  - `khaghani_get_telephone_entries($include_legacy_fallback = true)`:
    - Uses static per-request cache so calling it in Header, Contact, and Footer runs `wp_get_nav_menu_items()` only once per request.
    - Calls `wp_get_nav_menu_items($menu_id, ['post_status' => 'publish'])` (top-level items or all published items in `menu_order`, preserving admin drag-and-drop order).
    - If no menu is selected OR the menu has 0 valid `tel:` items, and `$include_legacy_fallback` is true, returns a single fallback entry built from `$contact['phone']` (`khaghani_get_contact_info()`), guaranteeing **100% backward compatibility**!
  - `khaghani_get_primary_phone()`: returns the legacy `$contact['phone']` if populated, or else the first entry from `khaghani_get_telephone_entries()` — keeping single-button placements (Header `.call-btn`, mobile `.kh-quick-call`, Product Single `.kh-consult`) always functional even if an admin only configures the telephone menu!
- **Reusable Presentation Component:**
  - **New file (1 component):** `/template-parts/components/phone-list.php` (invoked via a helper `khaghani_render_telephone_list($args)` or `get_template_part('template-parts/components/phone-list', null, ['variant' => 'footer' | 'contact' | 'compact', ...])`).
  - Markup: semantic `<ul class="kh-phone-list kh-phone-list--{variant}">` where each `<li>` contains `<a class="kh-phone-list__link" href="<?php echo esc_url($entry['href'], ['tel']); ?>">` with `<span class="kh-phone-list__label">` (RTL label) and `<bdi class="kh-phone-list__number" dir="ltr">` (LTR phone number) — accessible, large tap target (`>= 44px` on mobile), zero JS required.
- **Consumption Locations:**
  - **Footer (`template-parts/footer/footer-1.php`):** Col 2 replaces the single phone `<li>` with `khaghani_render_telephone_list(['variant' => 'footer'])` (styled cleanly in `assets/css/main.css` for dark `#1D2024` footer surface).
  - **Contact Page (`templates/page-contact.php`):** Renders the full labeled telephone directory inside the Contact Methods section (and/or dedicated telephone card list with `variant => 'contact'`), while Hero primary call button uses `khaghani_get_primary_phone()` (or scrolls to `#contact-phones` when multiple numbers exist — see Open Questions).
  - **Extensibility:** Any future theme location (e.g., About CTA, Product Single, Header dropdown) can call `khaghani_render_telephone_list(['variant' => '...'])` with zero duplicated logic.

### 2. Blog Archive, Single Post & Technical SEO Architecture

- **Files to Modify:**
  - `/inc/articles.php`: Add `khaghani_article_reading_time()`, `khaghani_related_articles_query()` (with category -> tag -> recent fallback), clean Persian date archive titles, `is_paged()` description suppression for author/date archives, and `khaghani_has_seo_plugin()` detection.
  - `/rank-math.php`: Add defensive `class_exists('\RankMath\Helper')` guards; keep Rank Math authoritative when active.
  - `/template-parts/articles/{archive,archive-header,breadcrumbs,card,comments,header,image,meta,related,single}.php`: Apply UX, semantic HTML5, linked card media, responsive `sizes`, reading time, author link, comment count, and breadcrumb pagination fixes.
  - `/search.php`: Handle array/string `post_type` cleanly and apply lightweight styling to untyped fallback results.
  - `/assets/css/articles.css`: Refine card hierarchy, badge contrast, line-clamping, active paginated pills, editorial bottom section, single-post prose rhythm, author card, related grid, and comments styling—strictly using `variables.css` tokens.
- **New File (1 optional modular file, justified by separation of concerns):**
  - `/inc/seo-fallback.php` (loaded from `functions.php` right after `inc/articles.php`): Encapsulates standalone SEO fallback hooks (`wp_head` for meta description, paginated archive canonicals, article search `noindex, follow`, Open Graph / Twitter Cards, and real-data `BlogPosting` / `CollectionPage` / `BreadcrumbList` JSON-LD). Short-circuits immediately (`if (khaghani_has_seo_plugin()) return;`) so **zero duplicate metadata or schema** can ever be emitted alongside Rank Math, Yoast SEO, AIOSEO, SEOPress, or The SEO Framework.

### 3. About Us & Contact Us Design Refinement Architecture

- **Preserve Identity:** Keep the established Khaghani Shop visual language from `variables.css` & `home.css` (`#1260D5` Royal Blue, `#0B397B` Deep Navy, `#EBF3FD` Ice Blue, `#F7F8FA` Soft Surface, `#FFFFFF` Cards, `Vazirmatn` typography, subtle bordered cards, 12px–24px radii). Do NOT invent a new brand identity.
- **About Us Files to Modify:**
  - `/assets/css/about.css`: Migrate 100% of colors, radii, shadows, and gutters to `variables.css`; fix alternating white/soft section backgrounds; fix `.kh-about-heading` description typography; raise text sizes and contrast to WCAG AA; add `--no-image` single-column grid modifiers; convert physical `right`/`left` rules to logical RTL CSS; remove `!important`.
  - `/templates/page-about.php` & `/template-parts/about/{hero,story,values,advantages,brands,trust,faq,contact}.php`: Switch `.kh-about-container` to `.container` (or align widths), add `--no-image` modifiers on Hero & Story, add safe icon rendering (Dashicons class / clean SVG / short symbol), add consistent breadcrumbs, and ensure fallback `<h1>` / native content has proper section framing.
  - `/inc/about/settings.php`: Include native `post_content` check in `khaghani_about_section_enabled('story')`, clarify icon field help text, and keep full compatibility with existing `_khaghani_about` post meta and legacy `khaghani_about_options`.
- **Contact Us Files to Modify:**
  - `/templates/page-contact.php`: Integrate the reusable Telephone Menu list (`template-parts/components/phone-list.php`), integrate multi-location support via `khaghani_get_store_locations()`, wrap native page content in `<section class="contact-content">`, add breadcrumbs, add explicit `sizes` to the hero featured image, and avoid redundant 4x repetition of a single phone number.
  - `/assets/css/contact.css`: Remove `-1.6px` Persian H1 letter-spacing, raise micro-sized 10px–12px text to legible Persian sizes, fix final CTA WCAG AA contrast, style `.contact-content` prose & form elements, style `.kh-phone-list--contact` and multi-branch location cards, restrict hover-lift to interactive links, use `overflow-x: clip`, and remove dead `.contact-method-telegram`.
- **Shared Reusable Files:**
  - `/assets/css/base.css` & `/assets/css/main.css`: Global `:focus-visible` rule, reusable `.kh-phone-list` base styles + footer dark variant, and footer inline-style cleanup (`template-parts/footer/footer-1.php`).
  - `/inc/enqueue.php`: Add `file_exists()` guard helper for `filemtime()`, and scope `main.js` only where needed.

---

## F. Staged Implementation Plan

Work is divided into **4 independent, reviewable stages** that can be implemented, tested, and verified sequentially without risking regressions.

### Stage 1 — Centralized Telephone Menu Setting & Reusable Component
- **Scope:** Add native WordPress menu selection setting to Theme Options (`contact` panel), implement safe `tel:` extraction/normalization with legacy fallback, ensure JSON export/import compatibility, create reusable `phone-list.php` component, and integrate it into Footer (`footer-1.php`) + global accessibility/focus cleanup.
- **Exact Files Expected to Change:**
  - Modified: `/inc/contact.php`, `/inc/theme-options/sections/header-1.php`, `/inc/theme-options/admin.php`, `/inc/content-admin.php`, `/assets/css/admin-settings.css`, `/template-parts/footer/footer-1.php`, `/assets/css/main.css`, `/assets/css/base.css`
  - Created: `/template-parts/components/phone-list.php`
- **Dependencies:** None (foundation for Stage 3 Contact page integration).
- **Risks:** Breaking JSON import/export in `inc/content-admin.php`; malformed menu URLs (non-`tel:`, Persian digits, deleted menu ID). Mitigated by strict `tel:` parser, `wp_get_nav_menu_object()` validation, and slug-based optional export.
- **Acceptance Criteria:**
  - Admin can select any existing WordPress menu under **تنظیمات قالب -> اطلاعات تماس** and save cleanly.
  - Footer displays all valid labeled telephone entries with RTL labels + LTR numbers (`tel:` links clickable on mobile).
  - Unset/empty/deleted menu gracefully falls back to legacy single phone without PHP warnings or broken markup.
  - Header call button, mobile quick-call bar, and Product Single consult button continue working seamlessly.
  - Settings JSON export & re-import succeeds with and without a selected telephone menu.
- **Required Tests:** PHP lint; Settings API save + invalid menu ID rejection; JSON export/import round-trip; RTL desktop + mobile visual check of Footer with 0, 1, and 4 phone entries; security test with malicious `javascript:` menu item URL (must be skipped/rejected).

### Stage 2 — Blog Archive, Single Post UX & Technical SEO
- **Scope:** Enhance blog archive/search/taxonomy/author/date UX, single-post reading experience, semantic HTML5 structure, related posts fallback, responsive image `sizes`, Rank Math defensive guards, and plugin-aware standalone SEO fallback (meta description, paginated canonicals, OG/Twitter, real-data `BlogPosting`/`CollectionPage`/`BreadcrumbList` JSON-LD).
- **Exact Files Expected to Change:**
  - Modified: `/functions.php` (require `inc/seo-fallback.php`), `/inc/articles.php`, `/rank-math.php`, `/search.php`, `/inc/enqueue.php`, `/template-parts/articles/{archive,archive-header,breadcrumbs,card,comments,header,image,meta,related,single}.php`, `/assets/css/articles.css`
  - Created: `/inc/seo-fallback.php`
- **Dependencies:** None (independent of Stages 1, 3, 4).
- **Risks:** Duplicate canonical, meta description, OG tags, or JSON-LD when Rank Math or Yoast is active. Mitigated by strict `khaghani_has_seo_plugin()` gate before emitting any fallback tag/schema.
- **Acceptance Criteria:**
  - Card images are clickable; cards maintain uniform alignment across 3/2/1 columns; category pills retain visual active state on paginated archives.
  - Single post closes `</article>` before post navigation, related posts, and comments; author box links to author archive; related posts fall back cleanly when category siblings < 3.
  - With Rank Math **active**: zero duplicate canonical, description, OG, or JSON-LD tags; breadcrumbs & Rank Math schema intact.
  - With Rank Math **inactive**: valid single `<meta name="description">`, self-referencing paginated canonical, `noindex, follow` on article search, OG/Twitter tags, and valid `BlogPosting` / `CollectionPage` / `BreadcrumbList` JSON-LD containing zero invented data.
- **Required Tests:** PHP lint; HTML5 & heading hierarchy audit (single H1, ordered H2–H4); Schema.org / Rich Results Validator check (both with Rank Math ON and OFF); paginated blog/category/tag/author/date/search crawlability tests; RTL desktop/tablet/mobile overflow check.

### Stage 3 — Contact Us Page Redesign & Multi-Phone / Multi-Location Integration
- **Scope:** Refine Contact Us page typography, WCAG AA contrast, spacing, native editor content framing (`.contact-content`), interactive card states, hero image `sizes`, breadcrumbs, multi-telephone menu directory integration, and multi-branch `khaghani_get_store_locations()` display.
- **Exact Files Expected to Change:**
  - Modified: `/templates/page-contact.php`, `/assets/css/contact.css`
- **Dependencies:** Stage 1 (uses `/template-parts/components/phone-list.php` and `khaghani_get_telephone_entries()`).
- **Risks:** Visual regressions when optional fields (featured image, excerpt, native body, WhatsApp, Instagram, email, hours, or multiple branches) are empty. Mitigated by testing both minimal and fully populated states.
- **Acceptance Criteria:**
  - Zero negative `letter-spacing` on Persian headings; all readable body/card text `>= 13px` with WCAG AA contrast (`>= 4.5:1`).
  - Native WordPress page content renders inside a cleanly styled section.
  - Multiple labeled phone numbers render cleanly from the selected Telephone Menu (with single-phone fallback) and multiple store branches render when configured.
  - Non-interactive cards (e.g., hours) do not fake clickable hover states.
  - No horizontal overflow from `360px` to `1440px+` in RTL.
- **Required Tests:** PHP lint; visual & responsive check (`360px`, `430px`, `768px`, `1024px`, `1440px`) with and without featured image, with native editor content/form, with 1 vs. 4 phone numbers, and with 1 vs. 2+ store locations.

### Stage 4 — About Us Page Design System Alignment & Bug Fixes
- **Scope:** Align About Us completely with `variables.css` design tokens and standard `.container`, fix alternating section surfaces, fix `.kh-about-heading` description selector & WCAG AA contrast, fix icon rendering, add `--no-image` single-column grid modifiers, fix story section native content detection, convert physical RTL properties to logical CSS, and refine mobile FAQ usability.
- **Exact Files Expected to Change:**
  - Modified: `/templates/page-about.php`, `/template-parts/about/{hero,story,values,advantages,brands,trust,faq,contact}.php`, `/inc/about/settings.php`, `/assets/css/about.css`
- **Dependencies:** None (can run in parallel with Stage 3, or right after).
- **Risks:** Existing saved `_khaghani_about` meta (e.g., emoji icons vs. CSS class icons, or sections intentionally left blank) could render unexpectedly if defaults change. Mitigated by supporting both emoji/text icons and Dashicons classes seamlessly, and keeping existing meta structure untouched.
- **Acceptance Criteria:**
  - Every color, radius, shadow, and container width matches `variables.css` and the rest of the storefront.
  - Alternating sections visually separate (`--white` vs `--bg-light`).
  - Section descriptions, card copy, and FAQ answers meet WCAG AA contrast and Persian readability (`>= 13.5px`–`15px`).
  - Hero and Story collapse cleanly to single-column layout when images are absent; Story renders native page content reliably.
  - FAQ summaries clear the `+`/`−` indicator cleanly on narrow mobile viewports.
- **Required Tests:** PHP lint; visual & responsive check (`360px`–`1440px`) with all 8 sections enabled, with missing Hero/Story images, with disabled Hero, with emoji & Dashicons class icons, and saving the About metabox in WP Admin.

---

## G. Quality Assurance Strategy

All verification after implementation must be performed in a real PHP 7.4+/8.2+ WordPress + WooCommerce environment (Local / staging) and recorded with real evidence:

1. **Static & Syntax Verification:**
   - Run `php -l` on every modified and newly created PHP file.
   - Verify no unauthorized frameworks, build files (`package.json`, `vite.config.*`, `src/`), inline `<script>` injections, or unintended edits were introduced (`git status` / `git diff`).
2. **Functional Testing:**
   - **Telephone Menu:** Create a WP menu with 3–5 labeled `tel:` entries (including Persian digits, spaces/dashes, and 1 invalid `javascript:` or `https:` link to verify filtering). Select it in Theme Settings -> Save -> verify Footer and Contact page render only valid `tel:` links in menu order. Delete or deselect the menu -> verify graceful fallback to legacy single phone. Export and re-import Settings JSON.
   - **Blog:** Test main blog index (`/blog/` and fallback `/?post_type=post` 301), page 2+, category, tag, author, date, matching/empty scoped article search, untyped search, password-protected post, paginated post (`<!--nextpage-->`), post with/without featured image, and post comments.
   - **About & Contact:** Test both pages with minimal content (no images, no optional sections) and full content (all sections, Gutenberg blocks, multi-locations, multi-phones).
3. **Technical SEO Verification:**
   - Inspect raw HTML `<head>` and JSON-LD in **two configurations**: (A) Rank Math active, (B) all SEO plugins deactivated.
   - Verify on every route: exactly 1 `<h1>`, logical `<h2>`–`<h4>` hierarchy, exactly 1 `<link rel="canonical">` (self-referencing on page 2+), exactly 1 `<meta name="description">`, `noindex, follow` on article search, zero duplicate OG/Twitter tags, and zero duplicate JSON-LD graphs.
   - Validate JSON-LD (`BlogPosting`, `CollectionPage`, `BreadcrumbList`) against Schema.org Validator / Google Rich Results Test.
   - Verify all `<img>` tags include `alt`, `width`/`height`, `srcset`/`sizes`, and appropriate `loading` (`eager` + `fetchpriority="high"` on LCP only; `lazy` below the fold).
4. **Responsive & RTL Testing:**
   - Test in Chrome/Firefox RTL at `360px`, `430px`, `768px`, `900px`, `1024px`, and `1440px`.
   - Confirm `document.documentElement.scrollWidth <= window.innerWidth` (zero horizontal overflow), proper `dir="ltr"` phone/email rendering without bidi scrambling, and mobile tap targets `>= 44x44px`.
5. **Accessibility Testing:**
   - Keyboard-only Tab navigation across Header, Breadcrumbs, Blog filters/cards/pagination, About FAQ `<details>`, Contact cards/phone list, and Footer links—confirming visible `:focus-visible` outline everywhere.
   - Check WCAG AA contrast (`>= 4.5:1` normal text, `>= 3:1` large text) on all buttons, muted text, dark CTA banners, and category badges over thumbnails.
   - Verify `aria-hidden="true"` on decorative SVGs, `aria-current="page"` on breadcrumbs/pagination, and valid landmark structure (`<header>`, `<nav>`, `<main id="primary">`, `<footer>`).
6. **Security & Compatibility Testing:**
   - Verify nonce, capability (`manage_options`, `edit_post`), and sanitization on all saved settings/metaboxes.
   - Verify `tel:` scheme allowlisting (`esc_url($href, ['tel'])`) and `http`/`https` restriction on social/map URLs.
   - Verify PHP 7.4+ compatibility (no PHP 8.0+-only syntax such as union types, `str_contains`, `match`, or named arguments).
7. **Regression Testing:**
   - Confirm WooCommerce Shop, Category/Brand/Vehicle filters, AJAX pagination, Product Single, Mini-Cart drawer, Cart, Checkout, My Account, Live Product Search REST API, Mega-Menu, Store Location dialog, and License Gate remain 100% functional and unchanged.

---

## Verification Scope & Limitations

- **Verified via Static Code Inspection:** All file paths, line numbers, PHP functions, WordPress hooks, CSS selectors, design tokens, and security/sanitization paths cited in Sections B and C were directly read and verified from repository source files.
- **Potential Issues Requiring Live Investigation:** Actual Rank Math database configuration on production/staging, existing `_khaghani_about` and `khaghani_options` stored values, and Gutenberg block rendering on real editorial articles (`POT-01`).
- **Could Not Be Verified in This Environment:** PHP syntax execution (`php -l`), live WordPress HTTP responses, database queries, Rank Math/WooCommerce runtime hook behavior, and browser visual/Core Web Vitals checks could not be executed because this container provides Node.js only (`php: not found`) with no WordPress/MySQL runtime.

---

## Open Questions & Required Decisions

Before proceeding to **Phase 02 (Implementation)**, please confirm your preferences on the following items:

1. **Header & Mobile Quick-Call Behavior with Multiple Telephones:**
   - Should the Header call button (`.call-btn`), Mobile sticky quick-call bar (`.kh-quick-call`), and Single Product consultation button (`.kh-consult`) continue using the primary single phone number (`khaghani_options['header_1']['phone']`, falling back to the first item in the Telephone Menu if blank), while the **Footer** and **Contact Us** page display the full multi-number Telephone Menu? *(Recommended for compact header/sticky bar UX — or should the Header / mobile quick-call open a compact phone picker when multiple numbers exist?)*
2. **Contact Page Hero CTA when Multiple Telephones Exist:**
   - When a Telephone Menu with multiple entries is configured, should the Contact page hero primary CTA button dial the first/primary number directly, or scroll smoothly to the multi-number telephone directory section (`#contact-phones`)?
3. **Standalone SEO Fallback Scope:**
   - Confirm that the theme should emit standalone technical SEO metadata + JSON-LD (`BlogPosting`, `CollectionPage`, `BreadcrumbList`, Open Graph/Twitter, paginated canonicals) **only when no SEO plugin (Rank Math / Yoast / AIOSEO / SEOPress / TSF) is active**, leaving Rank Math fully in charge whenever active.
4. **Unused `'footer'` Menu Location & Empty `/assets/js/about.js`:**
   - Should the currently unused `'footer'` nav menu location (`inc/setup.php:17`) and 0-byte `/assets/js/about.js` be left untouched during Phase 02 to stay strictly within scope, or do you want `/assets/js/about.js` removed?
5. **Approval to Proceed:**
   - Please confirm whether you approve this 4-stage plan as proposed or want to adjust stage order/scope before Phase 02 begins.
