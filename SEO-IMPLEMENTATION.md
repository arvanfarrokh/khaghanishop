# Technical SEO changes

Applied and verified on the Local khaghanishop site on 2026-12-18. Rank Math remains responsible for title, description, canonical, robots, and structured data. Theme hooks supply context or normalize its output.

| Area | Changed files |
| --- | --- |
| Blog URL, filter registration and Rank Math output | `inc/articles.php`, `rank-math.php` |
| Catalog paging, explicit vehicle filtering, and browser history | `inc/woocommerce/product-archive.php`, `template-parts/woocommerce/product-archive.php`, `assets/js/woocommerce-archive.js` |
| Store breadcrumbs, model links, home cards and footer links | `inc/woocommerce/bootstrap.php`, `inc/woocommerce/brand-widget.php`, `inc/woocommerce/storefront.php`, `template-parts/footer/footer-1.php`, `assets/css/woocommerce-storefront.css` |
| Main landmarks, fallback loop, and content pagination | `header.php`, `index.php`, `front-page.php`, `page.php`, `single.php`, `single-post.php`, `archive.php`, `search.php`, `404.php`, `inc/license-fallback-page.php`, `template-parts/articles/archive.php`, `templates/page-about.php`, `templates/page-contact.php`, `assets/css/base.css` |
| Responsive images, stylesheet loading and font | `template-parts/about/hero.php`, `templates/page-contact.php`, `assets/css/contact.css`, `inc/woocommerce/brand-widget.php`, `inc/enqueue.php`, `assets/css/variables.css`, `assets/fonts/Vazirmatn-VariableFont_wght.woff2` |

## Database settings

- WordPress Reading: new published static front and posts pages (Local IDs 332 and 333). The storefront remains at `/`, the posts index is at `/blog/`, and the old root query URL returns a permanent redirect.
- Rank Math: customized titles and descriptions for the front page, shop, and posts page; description for the Hyundai coil category; Persian 404 title; enabled breadcrumbs with the Persian home label and blog trail; suppressed the default Article schema on the static home page.
- Rank Math Sitemap: excluded cart, checkout, account, and the two original WordPress demo records. Demo records were retained with `noindex`. Category/brand sitemap settings were preserved pending selection of landing pages.
- WooCommerce: currency stays `IRT`. Rank Math's WooCommerce Offer price and ISO currency are normalized together to `IRR` in its JSON-LD graph. The storefront price and checkout configuration stay in toman.

## Validation and release

- All 82 PHP files and 12 JavaScript files passed syntax checks. All 13 unique URLs across the three final child sitemaps returned HTTP 200 with a self canonical and without a noindex directive.
- All 10 published product URLs emitted one Product and one BreadcrumbList; prices were still displayed in toman.
- With 14 temporary total catalog items, HTTP and AJAX page 2 returned products 13–14 and used `/shop/page/2/`; page 3 returned 404. Chrome verified the click and Back button. The four temporary products and two temporary template preview pages were removed.
- At the effective 416 px content width in Chrome, home, blog, product, and the temporary contact/about pages each had one main landmark, a matching skip target, and no horizontal document overflow. The contact preview with a media attachment emitted responsive image attributes.
- The WOFF2 font is 110,820 bytes versus 240,164 bytes for the original TTF. The HTTP response and stylesheet reference were verified. Shop and blog stylesheet links fell from 17 to 14; the sample product fell from 20 to 17.
- On staging, carry over Reading and Rank Math settings using actual destination page IDs. Verify production HTTPS URLs, sitemap and robots, structured-data eligibility, and mobile performance before release. Local tests do not establish indexing or Core Web Vitals in production.
