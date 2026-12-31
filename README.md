# llms.txt for WordPress (PHP, no plugin)

Dynamically generated `llms.txt` and full-content endpoints for **classic** WordPress themes — a single PHP file, no plugin, no static files.

It serves clean, Markdown-flavoured plain text for LLMs, following the spirit of [llmstxt.org](https://llmstxt.org) and extending it with full-content endpoints per category and tag.

> **Full walkthrough (German):** <https://marcelbest.com/webdesign/2026/llms-txt-fuer-wordpress-ohne-plugin/>
> The blog post explains the how and why in detail; this README is the quick start.

## Endpoints

| URL | Content |
|-----|---------|
| `/llms.txt` | Index of all pages, posts, categories and tags — list with short descriptions |
| `/llms-full.txt` | The N most recent posts with full content, plus all pages |
| `/llms-full-category-{slug}.txt` | All posts of a category, full content |
| `/llms-full-tag-{slug}.txt` | All posts of a tag, full content |

Only `/llms.txt` is part of the llmstxt.org spec; the full-content endpoints are an extension.

Running a shop? The optional second file adds your WooCommerce products to `/llms.txt` and `/llms-full.txt`, see [WooCommerce (optional)](#woocommerce-optional).

## Requirements

- WordPress with pretty permalinks enabled
- A **classic** theme (PHP `functions.php`). Block themes / full site editing are not supported without changes.
- PHP 8.0+

## Installation

1. Copy `llms-txt.php` into your theme, e.g. `inc/llms-txt.php`.
2. Require it from your theme's `functions.php`:
   ```php
   require get_template_directory() . '/inc/llms-txt.php';
   ```
3. Replace the `yourtheme_` function prefix and the `YOURTHEME_` constant prefix with your own namespace (function names, query vars and the rewrite-version option).
4. Flush permalinks once: **Settings → Permalinks → Save** (or re-activate the theme).

No dependencies, no build step.

## WooCommerce (optional)

For a blog without a shop, `llms-txt.php` is all you need. With WooCommerce, add the second file:

1. Copy `llms-txt-woocommerce.php` next to `llms-txt.php`, e.g. `inc/llms-txt-woocommerce.php`.
2. Require it as well:
   ```php
   require get_template_directory() . '/inc/llms-txt.php';
   require get_template_directory() . '/inc/llms-txt-woocommerce.php';
   ```
3. Replace the `yourtheme_` and `YOURTHEME_` prefixes in this file, too.

It adds a section with your products between the pages and the posts, named like your shop page:

- `/llms.txt` lists all products, one line each:
  ```
  ## Shop

  - [Beanie](https://example.com/shop/beanie/) — CHF 18.00: A warm beanie made of wool. [Tags: Winter]
  - [Hoodie](https://example.com/shop/hoodie/) — CHF 42.00 – CHF 45.00, sold out: A hoodie in three colours. [Tags: Winter]
  ```
- `/llms-full.txt` has the newest products with their full description, limited by `YOURTHEME_LLMS_FULL_POST_LIMIT` like the posts.

Cart, checkout and my account are excluded from all endpoints. Products that are hidden from the catalog, password-protected or marked with `_noindex` are left out, and so are sold-out products if WooCommerce is set to hide them.

If WooCommerce is not active, the file does nothing. You can leave it in the theme when you deactivate the plugin.

## Excluding content

Posts and pages with the `_noindex` post meta set to `'1'` are excluded from all endpoints. Other SEO plugins can hook into the `llms_txt_post_excluded` filter:

```php
add_filter( 'llms_txt_post_excluded', function( $excluded, $post_id ) {
    return $excluded || ( '1' === get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) );
}, 10, 2 );
```

Password-protected posts/pages, drafts and private content are excluded automatically.

## Adding your own sections

The action `llms_txt_sections` runs between the pages and the posts of `/llms.txt` and `/llms-full.txt`. The WooCommerce file uses it, and so can you, e.g. for a custom post type:

```php
add_action( 'llms_txt_sections', function( $full ) {
    echo "## Events\n\n";
    // One line per entry in llms.txt, the full content if $full is true.
    echo "\n";
} );
```

## Configuration

- `YOURTHEME_LLMS_FULL_POST_LIMIT` (default `20`) — number of posts included in `/llms-full.txt`, also the limit for the WooCommerce products.

## How content is cleaned

Raw post content is reduced to clean plain text before output:

- **Links** are kept as Markdown `[text](url)` so their URLs survive; dead links (same-page anchors, `javascript:`/`data:`, missing `href`) are dropped.
- **Images** contribute their `alt` text; an image wrapped in a link becomes `[alt](url)`.
- **Tables** become pipe-separated rows; block elements get proper line breaks (no run-on text).
- Shortcodes and HTML are stripped; entities are decoded to real characters.

## License

[GPL-2.0-or-later](LICENSE).

## Credits

Built by [Marcel Best](https://marcelbest.com). Issues and pull requests welcome.
