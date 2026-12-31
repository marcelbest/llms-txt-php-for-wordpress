<?php
// Full walkthrough: https://marcelbest.com/webdesign/2026/llms-txt-fuer-wordpress-ohne-plugin/ (German)

/**
 * WooCommerce products for llms.txt and llms-full.txt (optional)
 *
 * Extends llms-txt.php, which is required:
 * - /llms.txt       — all products, one line each: name, price, short description, tags
 * - /llms-full.txt  — the newest products with full description, as many as posts
 *                     (YOURTHEME_LLMS_FULL_POST_LIMIT)
 *
 * Cart, checkout and my account are excluded from all endpoints.
 */

// Without WooCommerce this file does nothing, so it can stay in the theme when
// the plugin is deactivated. Plugins are loaded before the theme.
if ( ! class_exists( 'WooCommerce' ) ) {
    return;
}

if ( ! function_exists( 'yourtheme_llms_woocommerce_excluded' ) ) :
/**
 * Excludes cart, checkout and my account, they have no content for LLMs. The
 * page IDs come from the WooCommerce settings.
 *
 * @param bool $excluded
 * @param int  $post_id
 * @return bool
 */
function yourtheme_llms_woocommerce_excluded( $excluded, $post_id ) {
    $pages = array(
        wc_get_page_id( 'cart' ),
        wc_get_page_id( 'checkout' ),
        wc_get_page_id( 'myaccount' ),
    );

    if ( in_array( (int) $post_id, $pages, true ) ) {
        return true;
    }

    return $excluded;
}
endif;
add_filter( 'llms_txt_post_excluded', 'yourtheme_llms_woocommerce_excluded', 10, 2 );

if ( ! function_exists( 'yourtheme_llms_woocommerce_products' ) ) :
/**
 * The newest products first. Left out are products with noindex, with a
 * password or not visible in the catalog, and products out of stock when
 * WooCommerce hides them.
 *
 * @param int $limit Number of products, -1 for all.
 * @return WP_Post[]
 */
function yourtheme_llms_woocommerce_products( $limit = -1 ) {
    $visibility = wc_get_product_visibility_term_ids();
    $hidden     = array( $visibility['exclude-from-catalog'] );

    if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
        $hidden[] = $visibility['outofstock'];
    }

    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'has_password'   => false,
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_visibility',
                'field'    => 'term_taxonomy_id',
                'terms'    => $hidden,
                'operator' => 'NOT IN',
            ),
        ),
    );

    $excluded = yourtheme_llms_get_excluded_ids( 'product' );
    if ( ! empty( $excluded ) ) {
        $args['post__not_in'] = $excluded;
    }

    return get_posts( $args );
}
endif;

if ( ! function_exists( 'yourtheme_llms_woocommerce_price' ) ) :
/**
 * The current price as plain text, a range for products with variations.
 * Products out of stock say so.
 *
 * @param WC_Product $product
 * @return string Empty for products without a price that are in stock.
 */
function yourtheme_llms_woocommerce_price( $product ) {
    // Without the former price and without the texts for screen readers, they
    // repeat the prices.
    $price = preg_replace(
        array( '#<del\b.*?</del>#is', '#<span class="screen-reader-text">.*?</span>#is' ),
        '',
        $product->get_price_html()
    );
    $price = yourtheme_llms_clean_inline( $price );
    $price = trim( preg_replace( '/\s+/u', ' ', $price ) );

    $parts = array();
    if ( '' !== $price ) {
        $parts[] = $price;
    }
    if ( ! $product->is_in_stock() ) {
        $parts[] = 'sold out';
    }

    return implode( ', ', $parts );
}
endif;

if ( ! function_exists( 'yourtheme_llms_woocommerce_section' ) ) :
/**
 * Prints the section with the products, between the pages and the posts.
 *
 * @param bool $full True for llms-full.txt, false for llms.txt.
 */
function yourtheme_llms_woocommerce_section( $full ) {
    $posts = yourtheme_llms_woocommerce_products( $full ? YOURTHEME_LLMS_FULL_POST_LIMIT : -1 );

    if ( ! $posts ) {
        return;
    }

    // Named like the shop page, -1 if the page is not set in WooCommerce.
    $shop_id = wc_get_page_id( 'shop' );
    $heading = $shop_id > 0 ? get_the_title( $shop_id ) : 'Shop';

    echo '## ' . yourtheme_llms_clean_inline( $heading ) . "\n\n";

    foreach ( $posts as $post ) {
        $product = wc_get_product( $post );
        if ( ! $product ) {
            continue;
        }

        $name    = yourtheme_llms_clean_inline( $product->get_name() );
        $link    = '[' . $name . '](' . esc_url_raw( $product->get_permalink() ) . ')';
        $price   = yourtheme_llms_woocommerce_price( $product );
        $terms   = get_the_terms( $post->ID, 'product_tag' );
        $tags    = is_array( $terms ) ? yourtheme_llms_clean_inline( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '';
        $excerpt = yourtheme_llms_clean_content( $post->post_excerpt );

        if ( $full ) {
            $meta = array();
            if ( '' !== $price ) {
                $meta[] = $price;
            }
            if ( '' !== $tags ) {
                $meta[] = 'Tags: ' . $tags;
            }

            // The classic editor indents the items of a list, in Markdown that
            // would be code.
            $content = yourtheme_llms_clean_content( $post->post_content );
            $content = preg_replace( array( '/^[ \t]+/m', '/(?:\r?\n){3,}/' ), array( '', "\n\n" ), $content );
            $blocks  = array_filter( array( '### ' . $link, implode( ' | ', $meta ), $excerpt, $content ), 'strlen' );

            echo implode( "\n\n", $blocks ) . "\n\n---\n\n";
            continue;
        }

        if ( '' === $excerpt ) {
            $excerpt = yourtheme_llms_clean_content( wp_trim_words( $post->post_content, 40, '...' ) );
        }
        // One line per product, a short description can have several paragraphs.
        $excerpt = preg_replace( '/\s+/u', ' ', $excerpt );

        echo '- ' . $link;
        if ( '' !== $price ) {
            echo ' — ' . $price;
        }
        if ( '' !== $excerpt ) {
            echo ': ' . $excerpt;
        }
        if ( '' !== $tags ) {
            echo ' [Tags: ' . $tags . ']';
        }
        echo "\n";
    }

    if ( ! $full ) {
        echo "\n";
    }
}
endif;
add_action( 'llms_txt_sections', 'yourtheme_llms_woocommerce_section' );
