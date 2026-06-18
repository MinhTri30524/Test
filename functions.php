<?php
/**
 * EpoLume clean WoodMart child theme.
 * Keep custom code here so parent WoodMart can update safely.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'epolume_show_customer_reviews' ) ) {
    function epolume_show_customer_reviews() {
        return true;
    }
}

if ( ! function_exists( 'epolume_disable_public_review_rendering' ) ) {
    function epolume_disable_public_review_rendering() {
        if ( epolume_show_customer_reviews() ) {
            return;
        }

        remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
        remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
        remove_action( 'woocommerce_review_before_comment_meta', 'woocommerce_review_display_rating', 10 );
    }
}

add_action( 'wp', 'epolume_disable_public_review_rendering', 20 );

add_filter( 'woocommerce_product_get_rating_html', function ( $html ) {
    return epolume_show_customer_reviews() ? $html : '';
}, 999 );

add_action( 'wp_head', function () {
    $favicon_url = get_stylesheet_directory_uri() . '/assets/epolume-favicon.svg';
    echo '<link rel="icon" href="' . esc_url( $favicon_url ) . '" type="image/svg+xml">' . "\n";
    echo '<link rel="shortcut icon" href="' . esc_url( $favicon_url ) . '" type="image/svg+xml">' . "\n";
}, 2 );

if ( ! function_exists( 'epolume_schema_contact_data' ) ) {
    function epolume_schema_contact_data() {
        return array(
            'name'        => 'EpoLume',
            'url'         => home_url( '/' ),
            'email'       => 'support@epolume.com',
            'telephone'   => '+84911730822',
            'address'     => array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => '69 TL 27, An Phu Dong',
                'addressLocality' => 'Ho Chi Minh',
                'addressRegion'   => 'Ho Chi Minh',
                'addressCountry'  => 'VN',
            ),
            'description' => 'Handmade epoxy resin night lights, ocean lamps, galaxy lamps, diorama lights, and gift-ready decor.',
        );
    }
}

if ( ! function_exists( 'epolume_schema_clean_text' ) ) {
    function epolume_schema_clean_text( $text, $limit = 320 ) {
        $text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );

        if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) && mb_strlen( $text ) > $limit ) {
            return rtrim( mb_substr( $text, 0, $limit - 1 ) ) . '.';
        }

        if ( strlen( $text ) > $limit ) {
            return rtrim( substr( $text, 0, $limit - 1 ) ) . '.';
        }

        return $text;
    }
}

if ( ! function_exists( 'epolume_output_json_ld' ) ) {
    function epolume_output_json_ld( array $schema ) {
        if ( ! apply_filters( 'epolume_enable_custom_schema', false ) ) {
            return;
        }

        if ( empty( $schema ) ) {
            return;
        }

        echo '<script type="application/ld+json" class="epolume-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }
}

if ( ! function_exists( 'epolume_browser_supports_webp' ) ) {
    function epolume_browser_supports_webp() {
        $accepts_webp = isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( (string) wp_unslash( $_SERVER['HTTP_ACCEPT'] ), 'image/webp' );
        return $accepts_webp || ! empty( $_COOKIE['_http_accept:image/webp'] );
    }
}

if ( ! function_exists( 'epolume_attachment_webp_url' ) ) {
    function epolume_attachment_webp_url( $attachment_id, $size ) {
        if ( ! epolume_browser_supports_webp() ) {
            return '';
        }

        $image = wp_get_attachment_image_src( $attachment_id, $size );
        if ( empty( $image[0] ) ) {
            return '';
        }

        $path = wp_parse_url( $image[0], PHP_URL_PATH );
        if ( ! $path || ! preg_match( '/\.(jpe?g|png)$/i', $path ) ) {
            return '';
        }

        $uploads = wp_get_upload_dir();
        if ( empty( $uploads['basedir'] ) || empty( $uploads['baseurl'] ) ) {
            return '';
        }

        $relative = ltrim( str_replace( wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ), '', $path ), '/' );
        $webp     = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $relative );
        $file     = trailingslashit( $uploads['basedir'] ) . $webp;

        if ( ! is_readable( $file ) ) {
            return '';
        }

        return trailingslashit( $uploads['baseurl'] ) . str_replace( '\\', '/', $webp );
    }
}

if ( ! function_exists( 'epolume_attachment_image_url' ) ) {
    function epolume_attachment_image_url( $attachment_id, $size ) {
        $webp = epolume_attachment_webp_url( $attachment_id, $size );
        if ( $webp ) {
            return $webp;
        }

        $image = wp_get_attachment_image_src( $attachment_id, $size );
        return ! empty( $image[0] ) ? $image[0] : wp_get_attachment_image_url( $attachment_id, $size );
    }
}

if ( ! function_exists( 'epolume_merchant_schema_shipping_details' ) ) {
    function epolume_merchant_schema_shipping_details() {
        return array(
            '@type'               => 'OfferShippingDetails',
            'shippingDestination' => array(
                '@type'          => 'DefinedRegion',
                'addressCountry' => 'US',
            ),
            'shippingRate'        => array(
                '@type'    => 'MonetaryAmount',
                'value'    => '20.00',
                'currency' => 'USD',
            ),
            'deliveryTime'        => array(
                '@type'        => 'ShippingDeliveryTime',
                'handlingTime' => array(
                    '@type'    => 'QuantitativeValue',
                    'minValue' => 5,
                    'maxValue' => 5,
                    'unitCode' => 'DAY',
                ),
                'transitTime'  => array(
                    '@type'    => 'QuantitativeValue',
                    'minValue' => 8,
                    'maxValue' => 10,
                    'unitCode' => 'DAY',
                ),
            ),
        );
    }
}

if ( ! function_exists( 'epolume_merchant_schema_return_policy' ) ) {
    function epolume_merchant_schema_return_policy() {
        return array(
            '@type'                => 'MerchantReturnPolicy',
            'applicableCountry'    => 'US',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays'   => 15,
            'merchantReturnLink'   => home_url( '/refund_returns/' ),
            'description'          => 'EpoLume reviews return or refund requests for damaged, defective, incorrect, or materially different items reported within 15 days of delivery.',
        );
    }
}

if ( ! function_exists( 'epolume_schema_type_contains' ) ) {
    function epolume_schema_type_contains( $type, $expected ) {
        if ( is_array( $type ) ) {
            return in_array( $expected, $type, true );
        }

        return $expected === $type;
    }
}

if ( ! function_exists( 'epolume_enrich_offer_schema' ) ) {
    function epolume_enrich_offer_schema( $schema ) {
        if ( ! is_array( $schema ) ) {
            return $schema;
        }

        if ( isset( $schema['@type'] ) && epolume_schema_type_contains( $schema['@type'], 'Offer' ) ) {
            if ( empty( $schema['shippingDetails'] ) ) {
                $schema['shippingDetails'] = epolume_merchant_schema_shipping_details();
            }

            if ( empty( $schema['hasMerchantReturnPolicy'] ) ) {
                $schema['hasMerchantReturnPolicy'] = epolume_merchant_schema_return_policy();
            }
        }

        foreach ( $schema as $key => $value ) {
            if ( is_array( $value ) ) {
                $schema[ $key ] = epolume_enrich_offer_schema( $value );
            }
        }

        return $schema;
    }
}

add_filter( 'rank_math/json_ld', function ( $data ) {
    if ( is_admin() || ! is_product() ) {
        return $data;
    }

    return epolume_enrich_offer_schema( $data );
}, 99 );

add_action( 'wp_head', function () {
    if ( is_admin() ) {
        return;
    }

    $contact = epolume_schema_contact_data();

    epolume_output_json_ld(
        array(
            '@context'     => 'https://schema.org',
            '@type'        => 'OnlineStore',
            '@id'          => home_url( '/#organization' ),
            'name'         => $contact['name'],
            'url'          => $contact['url'],
            'email'        => $contact['email'],
            'telephone'    => $contact['telephone'],
            'address'      => $contact['address'],
            'description'  => $contact['description'],
            'contactPoint' => array(
                '@type'             => 'ContactPoint',
                'contactType'       => 'customer support',
                'email'             => $contact['email'],
                'telephone'         => $contact['telephone'],
                'availableLanguage' => array( 'English' ),
                'url'               => home_url( '/contact-us/' ),
            ),
        )
    );
}, 30 );

if ( ! function_exists( 'epolume_google_ads_purchase_conversion_order' ) ) {
    function epolume_google_ads_purchase_conversion_order() {
        if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! function_exists( 'wc_get_order' ) ) {
            return false;
        }

        $order_id = absint( get_query_var( 'order-received' ) );
        if ( ! $order_id && isset( $GLOBALS['wp']->query_vars['order-received'] ) ) {
            $order_id = absint( $GLOBALS['wp']->query_vars['order-received'] );
        }

        if ( ! $order_id ) {
            return false;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return false;
        }

        $order_key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
        if ( ! $order_key || ! hash_equals( $order->get_order_key(), $order_key ) ) {
            return false;
        }

        return $order;
    }
}

add_action( 'wp_head', function () {
    if ( is_admin() ) {
        return;
    }

    $conversion_id    = 'AW-18177346360';
    $conversion_label = 'CIKFCOnK2LEcELiW0dtD';
    ?>
    <!-- Google tag (gtag.js) - Google Ads: <?php echo esc_html( $conversion_id ); ?> -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $conversion_id ); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo esc_js( $conversion_id ); ?>');
    </script>
    <?php

    $order = epolume_google_ads_purchase_conversion_order();
    if ( ! $order ) {
        return;
    }

    $tracked_meta_key = '_epolume_google_ads_purchase_conversion_18177346360';
    if ( 1 === (int) $order->get_meta( $tracked_meta_key, true ) ) {
        return;
    }

    $payload = array(
        'send_to'        => $conversion_id . '/' . $conversion_label,
        'value'          => (float) $order->get_total(),
        'currency'       => $order->get_currency(),
        'transaction_id' => (string) $order->get_order_number(),
    );

    $order->update_meta_data( $tracked_meta_key, 1 );
    $order->save_meta_data();
    ?>
    <!-- Event snippet for Google Ads purchase conversion -->
    <script>
        gtag('event', 'conversion', <?php echo wp_json_encode( $payload ); ?>);
    </script>
    <?php
}, 31 );

if ( ! function_exists( 'epolume_is_accurate_port_product' ) ) {
    function epolume_is_accurate_port_product() {
        if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
            return false;
        }

        static $is_port = null;
        if ( null !== $is_port ) {
            return $is_port;
        }

        $template = locate_template( 'template-parts/product/epolume-product-accurate-port.php', false, false );
        $is_port  = ! empty( $template );

        return $is_port;
    }
}

add_action( 'wp_enqueue_scripts', function () {
    $style_path = get_stylesheet_directory() . '/style.css';

    wp_enqueue_style(
        'woodmart-child-style',
        get_stylesheet_uri(),
        array( 'woodmart-style' ),
        file_exists( $style_path ) ? filemtime( $style_path ) : wp_get_theme()->get( 'Version' )
    );

    if ( function_exists( 'epolume_use_premium_checkout' ) && epolume_use_premium_checkout() ) {
        $preview_path = get_stylesheet_directory() . '/assets/css/epolume-checkout-premium-preview.css';
        wp_enqueue_style(
            'epolume-checkout-premium-preview',
            get_stylesheet_directory_uri() . '/assets/css/epolume-checkout-premium-preview.css',
            array( 'woodmart-child-style' ),
            file_exists( $preview_path ) ? filemtime( $preview_path ) : wp_get_theme()->get( 'Version' )
        );
    }
}, 10010 );

if ( ! function_exists( 'epolume_use_premium_checkout' ) ) {
    function epolume_use_premium_checkout() {
        return function_exists( 'is_checkout' ) && is_checkout() && ! isset( $_GET['epolume_checkout_classic'] );
    }
}

add_filter( 'body_class', function ( $classes ) {
    if ( function_exists( 'epolume_use_premium_checkout' ) && epolume_use_premium_checkout() ) {
        $classes[] = 'epolume-checkout-preview';
    }

    return $classes;
} );

if ( ! function_exists( 'epolume_header_search_bar' ) ) {
    function epolume_header_search_bar() {
        if ( is_admin() ) {
            return;
        }

        $query = get_search_query();
        ?>
        <div class="epolume-header-search" role="search" aria-label="<?php esc_attr_e( 'Product search', 'woodmart-child' ); ?>">
            <div class="epolume-header-search__inner">
                <form class="epolume-header-search__form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
                    <label class="screen-reader-text" for="epolumeHeaderSearchInput"><?php esc_html_e( 'Search EpoLume products', 'woodmart-child' ); ?></label>
                    <input id="epolumeHeaderSearchInput" type="search" name="s" value="<?php echo esc_attr( $query ); ?>" placeholder="<?php esc_attr_e( 'Search ocean, galaxy, animal lamps...', 'woodmart-child' ); ?>" autocomplete="off">
                    <input type="hidden" name="post_type" value="product">
                    <button type="submit"><?php esc_html_e( 'Search', 'woodmart-child' ); ?></button>
                </form>
                <nav class="epolume-header-search__quick" aria-label="<?php esc_attr_e( 'Popular product categories', 'woodmart-child' ); ?>">
                    <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'Shop all', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/product-category/ocean-lamp/' ) ); ?>"><?php esc_html_e( 'Ocean', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/product-category/animal-lamp/' ) ); ?>"><?php esc_html_e( 'Animal', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/product-category/character-resin-lamps/' ) ); ?>"><?php esc_html_e( 'Character Resin Lamps', 'woodmart-child' ); ?></a>
                </nav>
            </div>
        </div>
        <?php
    }
}

add_action( 'whb_after_header', 'epolume_header_search_bar', 15 );

if ( ! function_exists( 'epolume_is_ocean_category_first_page' ) ) {
    function epolume_is_ocean_category_first_page() {
        return function_exists( 'is_product_category' )
            && is_product_category( 'ocean-lamp' )
            && (int) get_query_var( 'paged' ) < 2;
    }
}

if ( ! function_exists( 'epolume_move_ocean_category_description' ) ) {
    function epolume_move_ocean_category_description() {
        if ( ! epolume_is_ocean_category_first_page() ) {
            return;
        }

        remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
        add_action( 'woocommerce_after_shop_loop', 'epolume_render_ocean_category_description_after_pagination', 20 );
    }
}

if ( ! function_exists( 'epolume_render_ocean_category_description_after_pagination' ) ) {
    function epolume_render_ocean_category_description_after_pagination() {
        if ( ! epolume_is_ocean_category_first_page() ) {
            return;
        }

        $description = term_description();
        if ( ! $description ) {
            return;
        }

        echo '<div class="term-description epolume-category-seo-description">' . wc_format_content( wp_kses_post( $description ) ) . '</div>';
    }
}

add_action( 'wp', 'epolume_move_ocean_category_description', 30 );

add_action( 'wp_footer', function () {
    if ( is_admin() ) {
        return;
    }
    ?>
    <script>
    (function () {
        var customOrders = document.querySelector('.whb-general-header .info-box-title');
        var infoBoxes = document.querySelectorAll('.whb-general-header .wd-info-box');
        infoBoxes.forEach(function (box) {
            var title = box.querySelector('.info-box-title');
            var link = box.querySelector('.wd-info-box-link');
            if (!title || !link) return;
            var text = title.textContent.trim().toLowerCase();
            if (text.indexOf('custom orders') !== -1 || text.indexOf('need help') !== -1) {
                link.href = 'https://epolume.com/contact-us/';
                link.removeAttribute('title');
                link.setAttribute('aria-label', text.indexOf('custom orders') !== -1 ? 'Contact EpoLume for custom orders' : 'Contact EpoLume support');
            }
        });
        document.querySelectorAll('.whb-general-header .wd-header-my-account .wd-tools-text').forEach(function (label) {
            var text = label.textContent.trim().toLowerCase();
            if (text.indexOf('hello,') === 0) {
                label.textContent = 'Account';
            }
        });
        void customOrders;
    }());
    </script>
    <?php
}, 80 );

if ( ! function_exists( 'epolume_site_footer' ) ) {
    function epolume_site_footer() {
        if ( is_admin() || ( function_exists( 'woodmart_is_woo_ajax' ) && woodmart_is_woo_ajax() ) ) {
            return;
        }

        $year = gmdate( 'Y' );
        ?>
        <footer class="epolume-site-footer" aria-label="<?php esc_attr_e( 'EpoLume footer', 'woodmart-child' ); ?>">
            <div class="epolume-site-footer__inner">
                <section class="epolume-site-footer__brand" aria-label="<?php esc_attr_e( 'EpoLume brand', 'woodmart-child' ); ?>">
                    <a class="epolume-site-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'EpoLume home', 'woodmart-child' ); ?>">
                        <svg viewBox="0 0 260 72" role="img" aria-label="<?php esc_attr_e( 'EpoLume', 'woodmart-child' ); ?>">
                            <circle cx="36" cy="36" r="23" fill="#F8F4EC" stroke="#70AD83" stroke-width="4"/>
                            <path d="M22 43c9-14 20-18 34-8-11-2-18 1-25 10z" fill="#70AD83"/>
                            <path d="M40 28c8 1 13 5 16 12-7-4-13-5-20-2z" fill="#D8B86F"/>
                            <text x="72" y="46" font-family="Georgia, serif" font-size="34" font-weight="700" fill="currentColor">EpoLume</text>
                        </svg>
                    </a>
                    <div class="epolume-site-footer__payments" aria-label="<?php esc_attr_e( 'Accepted secure payment methods', 'woodmart-child' ); ?>">
                        <span><?php esc_html_e( 'We accept', 'woodmart-child' ); ?></span>
                        <div class="epolume-site-footer__payment-logos" aria-hidden="true">
                            <span class="epolume-site-footer__payment-logo visa"><svg viewBox="0 0 64 28"><text x="4" y="20" fill="#2F4AA0" font-family="Arial Black, Arial, sans-serif" font-size="18" font-style="italic" font-weight="900">VISA</text></svg></span>
                            <span class="epolume-site-footer__payment-logo mastercard"><svg viewBox="0 0 64 28"><circle cx="25" cy="14" r="10" fill="#EB001B"/><circle cx="39" cy="14" r="10" fill="#F79E1B"/><path d="M32 6.5C34 8.4 35.2 11 35.2 14C35.2 17 34 19.6 32 21.5C30 19.6 28.8 17 28.8 14C28.8 11 30 8.4 32 6.5Z" fill="#FF5F00"/></svg></span>
                            <span class="epolume-site-footer__payment-logo amex"><svg viewBox="0 0 64 28"><rect x="3" y="4" width="58" height="20" rx="2" fill="#2E77BC"/><text x="11" y="18" fill="#FFFFFF" font-family="Arial Black, Arial, sans-serif" font-size="12" font-weight="900">AMEX</text></svg></span>
                            <span class="epolume-site-footer__payment-logo paypal"><svg viewBox="0 0 72 28"><text x="36" y="19" text-anchor="middle" font-family="Arial Black, Arial, sans-serif" font-size="15" font-weight="900"><tspan fill="#003087">Pay</tspan><tspan fill="#009CDE">Pal</tspan></text></svg></span>
                        </div>
                        <em><?php esc_html_e( 'Secure checkout · Tracked delivery · 15-day returns', 'woodmart-child' ); ?></em>
                    </div>
                </section>

                <nav class="epolume-site-footer__nav" aria-label="<?php esc_attr_e( 'Footer support links', 'woodmart-child' ); ?>">
                    <h2><?php esc_html_e( 'Support', 'woodmart-child' ); ?></h2>
                    <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact Us', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/shipping-policy/' ) ); ?>"><?php esc_html_e( 'Shipping Policy', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/refund_returns/' ) ); ?>"><?php esc_html_e( 'Refund & Returns', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() ); ?>"><?php esc_html_e( 'My Account', 'woodmart-child' ); ?></a>
                </nav>

                <nav class="epolume-site-footer__nav" aria-label="<?php esc_attr_e( 'Footer company and legal links', 'woodmart-child' ); ?>">
                    <h2><?php esc_html_e( 'About us', 'woodmart-child' ); ?></h2>
                    <a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>"><?php esc_html_e( 'About EpoLume', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/terms-conditions/' ) ); ?>"><?php esc_html_e( 'Terms & Conditions', 'woodmart-child' ); ?></a>
                    <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'woodmart-child' ); ?></a>
                    <a href="mailto:support@epolume.com"><?php esc_html_e( 'support@epolume.com', 'woodmart-child' ); ?></a>
                </nav>

                <address class="epolume-site-footer__contact">
                    <h2><?php esc_html_e( 'Contact', 'woodmart-child' ); ?></h2>
                    <span><?php esc_html_e( '69 TL 27, An Phu Dong', 'woodmart-child' ); ?></span>
                    <span><?php esc_html_e( 'Ho Chi Minh, Viet Nam', 'woodmart-child' ); ?></span>
                    <span class="epolume-site-footer__contact-row"><span><?php esc_html_e( 'Email', 'woodmart-child' ); ?></span><a href="mailto:support@epolume.com">support@epolume.com</a></span>
                    <span class="epolume-site-footer__contact-row"><span><?php esc_html_e( 'WhatsApp', 'woodmart-child' ); ?></span><a href="https://wa.me/84911730822">+84 911 730 822</a></span>
                </address>
            </div>
            <div class="epolume-site-footer__bottom">
                <p><?php echo esc_html( sprintf( __( '© %s EpoLume. All rights reserved.', 'woodmart-child' ), $year ) ); ?></p>
                <p><?php esc_html_e( 'Handmade resin decor · Secure checkout · Customer support', 'woodmart-child' ); ?></p>
            </div>
        </footer>
        <?php
    }
}

add_action( 'woodmart_before_wp_footer', 'epolume_site_footer', 8 );

add_action( 'init', function () {
    $auth_callback = function ( $allowed, $meta_key, $object_id, $user_id = 0, $cap = '', $caps = array() ) {
        unset( $allowed, $meta_key, $user_id, $cap, $caps );
        return current_user_can( 'edit_comment', $object_id );
    };

    $string_meta = array(
        '_epolume_review_variant',
        '_epolume_review_country',
        '_epolume_review_date',
        '_epolume_review_media_url',
        '_epolume_review_context',
    );

    foreach ( $string_meta as $meta_key ) {
        register_meta(
            'comment',
            $meta_key,
            array(
                'type'              => 'string',
                'single'            => true,
                'show_in_rest'      => true,
                'sanitize_callback' => 'sanitize_text_field',
                'auth_callback'     => $auth_callback,
            )
        );
    }

    register_meta(
        'comment',
        '_epolume_review_media_id',
        array(
            'type'              => 'integer',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'absint',
            'auth_callback'     => $auth_callback,
        )
    );

    register_meta(
        'comment',
        '_epolume_review_demo',
        array(
            'type'              => 'boolean',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'auth_callback'     => $auth_callback,
        )
    );
} );

// EpoLume product template: render the WooCommerce product page from the child theme.
add_action( 'template_redirect', function () {
    if ( ! epolume_is_accurate_port_product() ) {
        return;
    }

    $template = locate_template( 'template-parts/product/epolume-product-accurate-port.php', false, false );
    if ( ! $template ) {
        return;
    }

    global $product;
    if ( ! $product instanceof WC_Product ) {
        $product = wc_get_product( get_queried_object_id() );
    }

    if ( ! $product instanceof WC_Product ) {
        return;
    }

    status_header( 200 );
    get_header( 'shop' );
    do_action( 'woocommerce_before_single_product' );
    include $template;
    do_action( 'woocommerce_after_single_product' );
    get_footer( 'shop' );
    exit;
}, 0 );

// EpoLume product template assets.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! epolume_is_accurate_port_product() ) {
        return;
    }

    $css_path = get_stylesheet_directory() . '/assets/css/epolume-product-accurate-port.css';
    $js_path  = get_stylesheet_directory() . '/assets/js/epolume-product-accurate-port.js';

    if ( file_exists( $css_path ) ) {
        wp_enqueue_style(
            'epolume-product-accurate-port',
            get_stylesheet_directory_uri() . '/assets/css/epolume-product-accurate-port.css',
            array( 'woodmart-child-style' ),
            filemtime( $css_path )
        );
    }

    if ( file_exists( $js_path ) ) {
        wp_enqueue_script(
            'epolume-product-accurate-port',
            get_stylesheet_directory_uri() . '/assets/js/epolume-product-accurate-port.js',
            array( 'jquery' ),
            filemtime( $js_path ),
            true
        );

        wp_localize_script(
            'epolume-product-accurate-port',
            'epolumeChest',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'epolume_chest' ),
                'isLoggedIn' => is_user_logged_in(),
                'claimed'    => is_user_logged_in() ? (bool) get_user_meta( get_current_user_id(), 'epolume_chest_claimed', true ) : false,
                'loginUrl'   => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url( get_permalink() ),
                'googleUrl'  => apply_filters( 'epolume_chest_google_login_url', '' ),
                'googleReady' => (bool) get_option( 'wapu_auth_client_id' ) && (bool) get_option( 'wapu_auth_client_secret' ),
                'rewardCode' => 'WELCOME10',
            )
        );
    }
}, 30 );

function epolume_chest_store_lead( $email, $status ) {
    $email = sanitize_email( $email );

    if ( ! is_email( $email ) ) {
        return;
    }

    $leads = get_option( 'epolume_chest_email_leads', array() );
    if ( ! is_array( $leads ) ) {
        $leads = array();
    }

    $key           = md5( strtolower( $email ) );
    $leads[ $key ] = array(
        'email'      => $email,
        'status'     => sanitize_key( $status ),
        'product_id' => absint( $_POST['product_id'] ?? 0 ),
        'time'       => current_time( 'mysql' ),
    );

    if ( count( $leads ) > 500 ) {
        $leads = array_slice( $leads, -500, null, true );
    }

    update_option( 'epolume_chest_email_leads', $leads, false );
}

function epolume_chest_unique_username( $email ) {
    $base = sanitize_user( current( explode( '@', $email ) ), true );
    $base = $base ? $base : 'epolume_member';
    $name = $base;
    $i    = 2;

    while ( username_exists( $name ) ) {
        $name = $base . $i;
        $i++;
    }

    return $name;
}

function epolume_chest_claim_reward( $user_id ) {
    $claimed = get_user_meta( $user_id, 'epolume_chest_claimed', true );

    if ( $claimed ) {
        wp_send_json_success(
            array(
                'status'  => 'already_claimed',
                'message' => __( 'Congratulations, your member chest has already been opened. Your EpoLume reward is ready in this account.', 'woodmart-child' ),
                'code'    => '',
            )
        );
    }

    update_user_meta( $user_id, 'epolume_chest_claimed', current_time( 'mysql' ) );

    wp_send_json_success(
        array(
            'status'  => 'claimed',
            'message' => __( 'Your member reward is unlocked: 10% off your first order.', 'woodmart-child' ),
            'code'    => 'WELCOME10',
        )
    );
}

function epolume_chest_ajax_join() {
    check_ajax_referer( 'epolume_chest', 'nonce' );

    if ( is_user_logged_in() ) {
        epolume_chest_claim_reward( get_current_user_id() );
    }

    $mode  = sanitize_key( wp_unslash( $_POST['mode'] ?? 'register' ) );
    $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    if ( ! is_email( $email ) ) {
        wp_send_json_error(
            array(
                'message' => __( 'Enter a valid email to unlock your member reward.', 'woodmart-child' ),
            ),
            400
        );
    }

    epolume_chest_store_lead( $email, 'submitted' );

    if ( 'login' === $mode ) {
        $password = (string) wp_unslash( $_POST['password'] ?? '' );

        if ( '' === $password ) {
            wp_send_json_error(
                array(
                    'message' => __( 'Enter your password to log in and unlock the chest.', 'woodmart-child' ),
                ),
                400
            );
        }

        $user = wp_signon(
            array(
                'user_login'    => $email,
                'user_password' => $password,
                'remember'      => true,
            ),
            is_ssl()
        );

        if ( is_wp_error( $user ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'We could not log you in with those details. Please check your email and password.', 'woodmart-child' ),
                ),
                401
            );
        }

        wp_set_current_user( $user->ID );
        epolume_chest_store_lead( $email, 'logged_in_claim' );
        epolume_chest_claim_reward( $user->ID );
    }

    if ( email_exists( $email ) ) {
        epolume_chest_store_lead( $email, 'existing_member' );

        wp_send_json_success(
            array(
                'status'   => 'login_required',
                'message'  => __( 'This email already has an EpoLume member account. Please log in to unlock your remaining reward.', 'woodmart-child' ),
                'loginUrl' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url( get_permalink() ),
            )
        );
    }

    $password = (string) wp_unslash( $_POST['password'] ?? '' );
    if ( strlen( $password ) < 6 ) {
        wp_send_json_error(
            array(
                'message' => __( 'Create a password with at least 6 characters to register your member unlock.', 'woodmart-child' ),
            ),
            400
        );
    }

    $username = epolume_chest_unique_username( $email );
    $user_id  = wp_create_user( $username, $password, $email );

    if ( is_wp_error( $user_id ) ) {
        wp_send_json_error(
            array(
                'message' => __( 'We could not create your member unlock right now. Please try again.', 'woodmart-child' ),
            ),
            500
        );
    }

    $user = new WP_User( $user_id );
    $user->set_role( 'customer' );

    update_user_meta( $user_id, 'epolume_chest_email_optin', '1' );
    epolume_chest_store_lead( $email, 'new_member_claimed' );

    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id, true, is_ssl() );
    do_action( 'wp_login', $username, get_user_by( 'id', $user_id ) );

    update_user_meta( $user_id, 'epolume_chest_claimed', current_time( 'mysql' ) );

    wp_send_json_success(
        array(
            'status'  => 'registered_claimed',
            'message' => __( 'Welcome to EpoLume. Your member reward is unlocked: 10% off your first order.', 'woodmart-child' ),
            'code'    => 'WELCOME10',
        )
    );
}

add_action( 'wp_ajax_epolume_chest_join', 'epolume_chest_ajax_join' );
add_action( 'wp_ajax_nopriv_epolume_chest_join', 'epolume_chest_ajax_join' );

add_action( 'woocommerce_after_shop_loop_item_title', function () {
    if ( ! epolume_show_customer_reviews() ) {
        return;
    }

    global $product;

    if ( ! $product instanceof WC_Product ) {
        return;
    }

    $review_count = (int) $product->get_review_count();
    $average      = (float) $product->get_average_rating();
    $product_url  = $product->get_permalink();

    if ( $review_count < 1 || $average <= 0 ) {
        printf(
            '<a class="epolume-loop-rating-meta is-empty" href="%1$s" aria-label="%2$s">%3$s</a>',
            esc_url( $product_url ),
            esc_attr( sprintf( __( 'View %s product details', 'woodmart-child' ), $product->get_name() ) ),
            esc_html__( 'No reviews yet', 'woodmart-child' )
        );
        return;
    }

    $star_width = max( 0, min( 100, ( $average / 5 ) * 100 ) );
    $stars      = sprintf(
        '<span class="epolume-loop-rating-stars-bg">★★★★★</span><span class="epolume-loop-rating-stars-fill" style="width:%s%%">★★★★★</span>',
        esc_attr( number_format( $star_width, 2, '.', '' ) )
    );

    printf(
        '<a class="epolume-loop-rating-meta" href="%1$s" aria-label="%2$s"><span class="epolume-loop-rating-score">%3$s</span><span class="epolume-loop-rating-stars" aria-hidden="true">%4$s</span><span class="epolume-loop-rating-count">(%5$s)</span></a>',
        esc_url( $product_url ),
        esc_attr( sprintf( _n( 'Rated %1$s out of 5 from %2$d review', 'Rated %1$s out of 5 from %2$d reviews', $review_count, 'woodmart-child' ), number_format_i18n( $average, 1 ), $review_count ) ),
        esc_html( number_format_i18n( $average, 1 ) ),
        $stars, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        esc_html( number_format_i18n( $review_count ) )
    );
}, 6 );

function epolume_loop_rating_markup( WC_Product $product ) {
    if ( ! epolume_show_customer_reviews() ) {
        return '';
    }

    $review_count = (int) $product->get_review_count();
    $average      = (float) $product->get_average_rating();
    $product_url  = $product->get_permalink();

    if ( $review_count < 1 || $average <= 0 ) {
        return sprintf(
            '<a class="epolume-loop-rating-meta is-empty" href="%1$s" aria-label="%2$s">%3$s</a>',
            esc_url( $product_url ),
            esc_attr( sprintf( __( 'View %s product details', 'woodmart-child' ), $product->get_name() ) ),
            esc_html__( 'No reviews yet', 'woodmart-child' )
        );
    }

    $star_width = max( 0, min( 100, ( $average / 5 ) * 100 ) );
    $stars      = sprintf(
        '<span class="epolume-loop-rating-stars-bg">★★★★★</span><span class="epolume-loop-rating-stars-fill" style="width:%s%%">★★★★★</span>',
        esc_attr( number_format( $star_width, 2, '.', '' ) )
    );

    return sprintf(
        '<a class="epolume-loop-rating-meta" href="%1$s" aria-label="%2$s"><span class="epolume-loop-rating-score">%3$s</span><span class="epolume-loop-rating-stars" aria-hidden="true">%4$s</span><span class="epolume-loop-rating-count">(%5$s)</span></a>',
        esc_url( $product_url ),
        esc_attr( sprintf( _n( 'Rated %1$s out of 5 from %2$d review', 'Rated %1$s out of 5 from %2$d reviews', $review_count, 'woodmart-child' ), number_format_i18n( $average, 1 ), $review_count ) ),
        esc_html( number_format_i18n( $average, 1 ) ),
        $stars,
        esc_html( number_format_i18n( $review_count ) )
    );
}

function epolume_home_product_card( WC_Product $product ) {
    $image_id = $product->get_image_id();
    $image    = $image_id ? wp_get_attachment_image(
        $image_id,
        'woocommerce_thumbnail',
        false,
        array(
            'class'    => 'epolume-home-product__image',
            'loading'  => 'lazy',
            'decoding' => 'async',
        )
    ) : wc_placeholder_img( 'woocommerce_thumbnail' );

    ob_start();
    ?>
    <article class="epolume-home-product">
        <a class="epolume-home-product__media" href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
            <?php if ( $product->is_on_sale() ) : ?>
                <span class="epolume-home-product__badge"><?php esc_html_e( 'Sale', 'woodmart-child' ); ?></span>
            <?php endif; ?>
            <?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </a>
        <h3 class="epolume-home-product__title">
            <a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
        </h3>
        <?php echo epolume_loop_rating_markup( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="epolume-home-product__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
        <a class="epolume-home-product__cta" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'View product', 'woodmart-child' ); ?></a>
    </article>
    <?php
    return ob_get_clean();
}

function epolume_home_reviews_markup() {
    if ( ! epolume_show_customer_reviews() ) {
        return '';
    }

    $reviews = get_comments(
        array(
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => 3,
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
        )
    );

    if ( empty( $reviews ) ) {
        return '';
    }

    ob_start();
    ?>
    <section class="epolume-home-section epolume-home-reviews" aria-label="<?php esc_attr_e( 'Customer reviews', 'woodmart-child' ); ?>">
        <div class="epolume-home-section__head">
            <p><?php esc_html_e( 'CUSTOMER TRUST', 'woodmart-child' ); ?></p>
            <h2><?php esc_html_e( 'Real reviews from EpoLume customers.', 'woodmart-child' ); ?></h2>
        </div>
        <div class="epolume-home-reviews__grid">
            <?php foreach ( $reviews as $review ) : ?>
                <?php
                $rating  = (int) get_comment_meta( $review->comment_ID, 'rating', true );
                $product = wc_get_product( $review->comment_post_ID );
                if ( ! $product instanceof WC_Product ) {
                    continue;
                }
                ?>
                <article class="epolume-home-review">
                    <div class="epolume-home-review__top">
                        <strong><?php echo esc_html( get_comment_author( $review ) ); ?></strong>
                        <span><?php esc_html_e( 'Verified purchase', 'woodmart-child' ); ?></span>
                    </div>
                    <div class="epolume-home-review__stars" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'woodmart-child' ), $rating ) ); ?>">
                        <?php echo esc_html( str_repeat( '★', max( 0, min( 5, $rating ) ) ) . str_repeat( '☆', max( 0, 5 - $rating ) ) ); ?>
                    </div>
                    <p><?php echo esc_html( wp_trim_words( $review->comment_content, 24 ) ); ?></p>
                    <a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

function epolume_home_sales_ready_shortcode() {
    if ( ! function_exists( 'wc_get_products' ) ) {
        return '';
    }

    $products = wc_get_products(
        array(
            'status'  => 'publish',
            'limit'   => 8,
            'orderby' => 'rating',
            'order'   => 'DESC',
        )
    );

    if ( empty( $products ) ) {
        return '';
    }

    $hero_product = $products[0];
    $hero_image   = '';
    if ( $hero_product instanceof WC_Product && $hero_product->get_image_id() ) {
        $hero_image = wp_get_attachment_image(
            $hero_product->get_image_id(),
            'large',
            false,
            array(
                'class'         => 'epolume-home-hero__image',
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'decoding'      => 'async',
            )
        );
    }

    ob_start();
    ?>
    <div class="epolume-home-shell">
        <section class="epolume-home-hero" aria-label="<?php esc_attr_e( 'EpoLume handmade resin lamps', 'woodmart-child' ); ?>">
            <div class="epolume-home-hero__copy">
                <p class="epolume-home-eyebrow"><?php esc_html_e( 'HANDCRAFTED RESIN LAMPS', 'woodmart-child' ); ?></p>
                <h1><?php esc_html_e( 'Handmade resin lamps made to glow.', 'woodmart-child' ); ?></h1>
                <p class="epolume-home-hero__lead"><?php esc_html_e( 'Shop ocean, flower, galaxy, and diorama night lights crafted in small batches with tracked delivery and secure checkout.', 'woodmart-child' ); ?></p>
                <div class="epolume-home-hero__actions">
                    <a class="epolume-home-btn epolume-home-btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop best sellers', 'woodmart-child' ); ?></a>
                    <a class="epolume-home-btn epolume-home-btn--ghost" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Custom order', 'woodmart-child' ); ?></a>
                </div>
                <div class="epolume-home-trustline" aria-label="<?php esc_attr_e( 'Store trust information', 'woodmart-child' ); ?>">
                    <span><?php esc_html_e( 'Handmade in small batches', 'woodmart-child' ); ?></span>
                    <span><?php esc_html_e( 'Secure checkout', 'woodmart-child' ); ?></span>
                    <span><?php esc_html_e( 'Tracked delivery', 'woodmart-child' ); ?></span>
                </div>
            </div>
            <a class="epolume-home-hero__media" href="<?php echo esc_url( $hero_product->get_permalink() ); ?>">
                <?php echo $hero_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php esc_html_e( 'Featured handmade lamp', 'woodmart-child' ); ?></span>
            </a>
        </section>

        <section class="epolume-home-strip" aria-label="<?php esc_attr_e( 'Shopping confidence', 'woodmart-child' ); ?>">
            <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact support', 'woodmart-child' ); ?></a>
            <a href="<?php echo esc_url( home_url( '/shipping-policy/' ) ); ?>"><?php esc_html_e( 'Shipping policy', 'woodmart-child' ); ?></a>
            <a href="<?php echo esc_url( home_url( '/refund_returns/' ) ); ?>"><?php esc_html_e( 'Refund & returns', 'woodmart-child' ); ?></a>
            <a href="<?php echo esc_url( home_url( '/terms-conditions/' ) ); ?>"><?php esc_html_e( 'Terms', 'woodmart-child' ); ?></a>
            <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy policy', 'woodmart-child' ); ?></a>
        </section>

        <section class="epolume-home-section epolume-home-products" aria-label="<?php esc_attr_e( 'Best-selling EpoLume lamps', 'woodmart-child' ); ?>">
            <div class="epolume-home-section__head">
                <p><?php esc_html_e( 'BEST SELLERS', 'woodmart-child' ); ?></p>
                <h2><?php esc_html_e( 'Gift-ready lamps customers choose first.', 'woodmart-child' ); ?></h2>
            </div>
            <div class="epolume-home-products__grid">
                <?php foreach ( $products as $product ) : ?>
                    <?php
                    if ( $product instanceof WC_Product ) {
                        echo epolume_home_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                <?php endforeach; ?>
            </div>
        </section>

        <?php echo epolume_home_videos_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <section class="epolume-home-section epolume-home-categories" aria-label="<?php esc_attr_e( 'Shop EpoLume collections', 'woodmart-child' ); ?>">
            <div class="epolume-home-section__head">
                <p><?php esc_html_e( 'COLLECTIONS', 'woodmart-child' ); ?></p>
                <h2><?php esc_html_e( 'Find the mood that fits the room.', 'woodmart-child' ); ?></h2>
            </div>
            <div class="epolume-home-categories__grid">
                <a href="<?php echo esc_url( home_url( '/product-category/flower-lamp/' ) ); ?>"><strong><?php esc_html_e( 'Flower lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Soft glow for gifts and bedrooms', 'woodmart-child' ); ?></span></a>
                <a href="<?php echo esc_url( home_url( '/product-category/ocean-lamp/' ) ); ?>"><strong><?php esc_html_e( 'Ocean lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Depth, movement, and resin clarity', 'woodmart-child' ); ?></span></a>
                <a href="<?php echo esc_url( home_url( '/product-category/galaxy-lamp/' ) ); ?>"><strong><?php esc_html_e( 'Galaxy lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Night-sky pieces with atmosphere', 'woodmart-child' ); ?></span></a>
                <a href="<?php echo esc_url( home_url( '/product-category/animal-lamp/' ) ); ?>"><strong><?php esc_html_e( 'Animal lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Playful handmade pieces with character', 'woodmart-child' ); ?></span></a>
                <a href="<?php echo esc_url( home_url( '/product-category/character-resin-lamps/' ) ); ?>"><strong><?php esc_html_e( 'Character Resin Lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Character-inspired resin displays', 'woodmart-child' ); ?></span></a>
                <a href="<?php echo esc_url( home_url( '/product-category/custom-lamp/' ) ); ?>"><strong><?php esc_html_e( 'Custom lamps', 'woodmart-child' ); ?></strong><span><?php esc_html_e( 'Personal themes for meaningful gifts', 'woodmart-child' ); ?></span></a>
            </div>
        </section>

        <?php echo epolume_home_marquee_markup(); ?>

        <?php echo epolume_home_images_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <?php echo epolume_home_reviews_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <section class="epolume-home-final">
            <p><?php esc_html_e( 'READY TO FIND YOUR GLOW?', 'woodmart-child' ); ?></p>
            <h2><?php esc_html_e( 'Choose a handcrafted resin lamp for your desk, bedroom, or next meaningful gift.', 'woodmart-child' ); ?></h2>
            <a class="epolume-home-btn epolume-home-btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop all lamps', 'woodmart-child' ); ?></a>
        </section>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'epolume_home_sales_ready', 'epolume_home_sales_ready_shortcode' );

function epolume_home_marquee_markup() {
    $text = 'Handcrafted Resin Lamp';
    $gradient = 'linear-gradient(193deg, rgba(16, 49, 142, 1), rgba(232, 215, 255, 1))';
    ob_start();
    ?>
    <section class="epolume-home-marquee">
        <div class="epolume-home-marquee__track">
            <?php for ( $i = 0; $i < 8; $i++ ) : ?>
                <span class="epolume-home-marquee__text"<?php echo $i > 0 ? ' aria-hidden="true"' : ''; ?>>
                    <span style="background: <?php echo esc_attr( $gradient ); ?>; -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo esc_html( $text ); ?>
                    </span>
                </span>
            <?php endfor; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

function epolume_home_videos_markup() {
    $poster = 'https://rescenestudio.com/cdn/shop/files/preview_images/7d6a5eec1d3f4ed5a03f22147fe68165.thumbnail.0000000000.jpg?v=1768823474';

    $videos = array(
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/e56f21f107dd4fdfa35b813527f30a0c/e56f21f107dd4fdfa35b813527f30a0c.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/e56f21f107dd4fdfa35b813527f30a0c/e56f21f107dd4fdfa35b813527f30a0c.HD-1080p-7.2Mbps-67278753.mp4?v=0',
        ),
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/028effa0793045f894e575498f398591/028effa0793045f894e575498f398591.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/028effa0793045f894e575498f398591/028effa0793045f894e575498f398591.HD-1080p-7.2Mbps-67278754.mp4?v=0',
        ),
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/41359d3ab0924abf9fa6666ce5680b9a/41359d3ab0924abf9fa6666ce5680b9a.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/41359d3ab0924abf9fa6666ce5680b9a/41359d3ab0924abf9fa6666ce5680b9a.HD-1080p-7.2Mbps-67278752.mp4?v=0',
        ),
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/4377ed34a686415fb01c44d2f7cb4156/4377ed34a686415fb01c44d2f7cb4156.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/4377ed34a686415fb01c44d2f7cb4156/4377ed34a686415fb01c44d2f7cb4156.HD-1080p-7.2Mbps-67279977.mp4?v=0',
        ),
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/5c55cb045fee4e4a99b4f8c3fd97ae66/5c55cb045fee4e4a99b4f8c3fd97ae66.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/5c55cb045fee4e4a99b4f8c3fd97ae66/5c55cb045fee4e4a99b4f8c3fd97ae66.HD-1080p-7.2Mbps-64772843.mp4?v=0',
        ),
        array(
            'hls' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/b488be94111d445bad0f57570b0a5c27/b488be94111d445bad0f57570b0a5c27.m3u8?v=0',
            'mp4' => 'https://rescenestudio.com/cdn/shop/videos/c/vp/b488be94111d445bad0f57570b0a5c27/b488be94111d445bad0f57570b0a5c27.HD-1080p-7.2Mbps-64533258.mp4?v=0',
        ),
    );

    $total       = count( $videos );
    $visible     = 4;
    $clone_count = $visible;

    ob_start();
    ?>
    <section class="epolume-home-section epolume-home-videos" aria-label="Product video showcases">
        <div class="epolume-home-section__head">
            <p><?php esc_html_e( 'VIDEOS', 'woodmart-child' ); ?></p>
            <h2><?php esc_html_e( 'See the glow in motion.', 'woodmart-child' ); ?></h2>
        </div>
        <div class="epolume-home-videos__wrapper" data-interval="5000" data-total="<?php echo esc_attr( $total ); ?>">
            <div class="epolume-home-videos__track">
                <?php for ( $i = 0; $i < $total; $i++ ) :
                    $v = $videos[ $i % count( $videos ) ];
                ?>
                    <div class="epolume-home-videos__slide">
                        <video autoplay loop muted playsinline disablepictureinpicture preload="auto" poster="<?php echo esc_url( $poster ); ?>">
                            <source src="<?php echo esc_url( $v['hls'] ); ?>" type="application/x-mpegURL">
                            <source src="<?php echo esc_url( $v['mp4'] ); ?>" type="video/mp4">
                        </video>
                    </div>
                <?php endfor; ?>
                <?php for ( $i = 0; $i < $clone_count; $i++ ) :
                    $v = $videos[ $i % count( $videos ) ];
                ?>
                    <div class="epolume-home-videos__slide epolume-home-videos__slide--clone">
                        <video autoplay loop muted playsinline disablepictureinpicture preload="auto" poster="<?php echo esc_url( $poster ); ?>">
                            <source src="<?php echo esc_url( $v['hls'] ); ?>" type="application/x-mpegURL">
                            <source src="<?php echo esc_url( $v['mp4'] ); ?>" type="video/mp4">
                        </video>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <div class="epolume-home-videos__dots"></div>
    </section>
    <script>
    (function(){
        var wrapper = document.querySelector('.epolume-home-videos__wrapper');
        if (!wrapper) return;
        var track   = wrapper.querySelector('.epolume-home-videos__track');
        var slides  = wrapper.querySelectorAll('.epolume-home-videos__slide');
        var total   = parseInt(wrapper.getAttribute('data-total')) || 6;
        var interval = parseInt(wrapper.getAttribute('data-interval')) || 5000;
        var current = 0;
        var dotsContainer = document.querySelector('.epolume-home-videos__dots');
        var dots = [];

        function updateDots() {
            dots.forEach(function(d, i) {
                d.classList.toggle('active', i === current);
            });
        }

        if (dotsContainer) {
            for (var i = 0; i < total; i++) {
                var dot = document.createElement('button');
                dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                dot.addEventListener('click', function(idx) {
                    return function() { goTo(idx); };
                }(i));
                dotsContainer.appendChild(dot);
                dots.push(dot);
            }
            updateDots();
        }

        function goTo(index) {
            if (index >= total) {
                current = 0;
                track.style.transition = 'none';
                track.style.transform = 'translateX(0)';
                track.offsetHeight;
                track.style.transition = 'transform 0.7s ease';
                updateDots();
                return;
            }
            if (index < 0) index = 0;
            current = index;
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            track.style.transform = 'translateX(-' + (current * slideW) + 'px)';
            updateDots();
        }
        track.style.transition = 'transform 0.7s ease';
        setInterval(function() {
            goTo(current + 1);
        }, interval);

        var startX = 0, isDragging = false;
        track.addEventListener('mousedown', function(e) {
            startX = e.pageX;
            isDragging = true;
            track.style.cursor = 'grabbing';
        });
        document.addEventListener('mousemove', function(e) {
            if (!isDragging) return;
            track.style.transition = 'none';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.pageX - startX;
            track.style.transform = 'translateX(' + (dx - current * slideW) + 'px)';
        });
        document.addEventListener('mouseup', function(e) {
            if (!isDragging) return;
            isDragging = false;
            track.style.cursor = '';
            track.style.transition = 'transform 0.7s ease';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.pageX - startX;
            if (dx < -50) goTo(current + 1);
            else if (dx > 50) goTo(current - 1);
            else goTo(current);
        });
        track.addEventListener('touchstart', function(e) {
            startX = e.touches[0].pageX;
        }, {passive: true});
        track.addEventListener('touchmove', function(e) {
            track.style.transition = 'none';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.touches[0].pageX - startX;
            track.style.transform = 'translateX(' + (dx - current * slideW) + 'px)';
        }, {passive: true});
        track.addEventListener('touchend', function(e) {
            track.style.transition = 'transform 0.7s ease';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.changedTouches[0].pageX - startX;
            if (dx < -50) goTo(current + 1);
            else if (dx > 50) goTo(current - 1);
            else goTo(current);
        }, {passive: true});
    })();
    </script>
    <?php
    return ob_get_clean();
}

function epolume_home_images_markup() {
    $images = array(
        'https://rescenestudio.com/cdn/shop/files/Darth_Vader_Resin_Lamp_02.jpg?v=1781342027&width=3840',
        'https://rescenestudio.com/cdn/shop/files/Darth_Varder_Resin_Lamp_03.jpg?v=1781342027&width=3840',
        'https://rescenestudio.com/cdn/shop/files/Darth_Vader_Resin_Lamp_086bbfa7-69b1-4002-81f9-2297335f5980.jpg?v=1781342027&width=3840',
        'https://rescenestudio.com/cdn/shop/files/Darth_Vader_Resin_Lamp_086bbfa7-69b1-4002-81f9-2297335f5980.jpg?v=1781342027&width=3840',
        'https://rescenestudio.com/cdn/shop/files/Hulk_Resin_Lamp.jpg?v=1778928444&width=3840',
        'https://rescenestudio.com/cdn/shop/files/Goku_vs_Vegeta_Resin_Lamp.jpg?v=1778928444&width=3840',
    );

    $total       = count( $images );
    $visible     = 4;
    $clone_count = $visible;

    ob_start();
    ?>
    <section class="epolume-home-section epolume-home-images" aria-label="Product image gallery">
        <div class="epolume-home-section__head">
            <p><?php esc_html_e( 'GALLERY', 'woodmart-child' ); ?></p>
            <h2><?php esc_html_e( 'See the craft up close.', 'woodmart-child' ); ?></h2>
        </div>
        <div class="epolume-home-images__wrapper" data-total="<?php echo esc_attr( $total ); ?>">
            <button class="epolume-home-images__arrow epolume-home-images__arrow--prev" aria-label="Previous">&#10094;</button>
            <div class="epolume-home-images__track">
                <?php for ( $i = 0; $i < $total; $i++ ) : ?>
                    <div class="epolume-home-images__slide">
                        <img src="<?php echo esc_url( $images[ $i ] ); ?>" alt="" loading="lazy">
                    </div>
                <?php endfor; ?>
                <?php for ( $i = 0; $i < $clone_count; $i++ ) : ?>
                    <div class="epolume-home-images__slide epolume-home-images__slide--clone">
                        <img src="<?php echo esc_url( $images[ $i ] ); ?>" alt="" loading="lazy">
                    </div>
                <?php endfor; ?>
            </div>
            <button class="epolume-home-images__arrow epolume-home-images__arrow--next" aria-label="Next">&#10095;</button>
        </div>
        <div class="epolume-home-images__dots"></div>
    </section>
    <script>
    (function(){
        var wrapper = document.querySelector('.epolume-home-images__wrapper');
        if (!wrapper) return;
        var track   = wrapper.querySelector('.epolume-home-images__track');
        var slides  = wrapper.querySelectorAll('.epolume-home-images__slide');
        var total   = parseInt(wrapper.getAttribute('data-total')) || 6;
        var current = 0;
        var prevBtn = wrapper.querySelector('.epolume-home-images__arrow--prev');
        var nextBtn = wrapper.querySelector('.epolume-home-images__arrow--next');
        var dotsContainer = wrapper.nextElementSibling;
        var dots = [];

        function updateDots() {
            dots.forEach(function(d, i) {
                d.classList.toggle('active', i === current);
            });
        }
        if (dotsContainer) {
            for (var i = 0; i < total; i++) {
                var dot = document.createElement('button');
                dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                dot.addEventListener('click', function(idx) {
                    return function() { goTo(idx); };
                }(i));
                dotsContainer.appendChild(dot);
                dots.push(dot);
            }
            updateDots();
        }

        function goTo(index) {
            if (index >= total) {
                current = 0;
                track.style.transition = 'none';
                track.style.transform = 'translateX(0)';
                track.offsetHeight;
                track.style.transition = 'transform 0.7s ease';
                updateDots();
                return;
            }
            if (index < 0) index = total - 1;
            current = index;
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            track.style.transform = 'translateX(-' + (current * slideW) + 'px)';
            updateDots();
        }
        track.style.transition = 'transform 0.7s ease';

        if (prevBtn) prevBtn.addEventListener('click', function() { goTo(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function() { goTo(current + 1); });

        var startX = 0, isDragging = false;
        track.addEventListener('mousedown', function(e) {
            startX = e.pageX;
            isDragging = true;
            track.style.cursor = 'grabbing';
        });
        document.addEventListener('mousemove', function(e) {
            if (!isDragging) return;
            track.style.transition = 'none';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.pageX - startX;
            track.style.transform = 'translateX(' + (dx - current * slideW) + 'px)';
        });
        document.addEventListener('mouseup', function(e) {
            if (!isDragging) return;
            isDragging = false;
            track.style.cursor = '';
            track.style.transition = 'transform 0.7s ease';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.pageX - startX;
            if (dx < -50) goTo(current + 1);
            else if (dx > 50) goTo(current - 1);
            else goTo(current);
        });
        track.addEventListener('touchstart', function(e) {
            startX = e.touches[0].pageX;
        }, {passive: true});
        track.addEventListener('touchmove', function(e) {
            track.style.transition = 'none';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.touches[0].pageX - startX;
            track.style.transform = 'translateX(' + (dx - current * slideW) + 'px)';
        }, {passive: true});
        track.addEventListener('touchend', function(e) {
            track.style.transition = 'transform 0.7s ease';
            var slideW = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(slides[0]).marginRight || 0);
            var dx = e.changedTouches[0].pageX - startX;
            if (dx < -50) goTo(current + 1);
            else if (dx > 50) goTo(current - 1);
            else goTo(current);
        }, {passive: true});
    })();
    </script>
    <?php
    return ob_get_clean();
}

add_filter( 'body_class', function ( $classes ) {
    if ( ! epolume_is_accurate_port_product() ) {
        return $classes;
    }

    $classes[] = 'epolume-product-port';

    $remove = array(
        'sticky-toolbar-on',
        'wd-sticky-btn-on',
        'wd-sticky-btn-on-mb',
    );

    return array_values( array_diff( $classes, $remove ) );
}, 20 );

add_action( 'wp_head', function () {
    if ( ! epolume_is_accurate_port_product() ) {
        return;
    }

    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product instanceof WC_Product ) {
        return;
    }

    $image_ids = array_filter( array_unique( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
    $images    = array();

    foreach ( array_slice( $image_ids, 0, 8 ) as $image_id ) {
        $image_url = wp_get_attachment_image_url( $image_id, 'full' );
        if ( $image_url ) {
            $images[] = $image_url;
        }
    }

    $description = epolume_schema_clean_text( $product->get_short_description() );
    if ( '' === $description ) {
        $description = epolume_schema_clean_text( $product->get_description() );
    }
    if ( '' === $description ) {
        $description = sprintf( '%s by EpoLume, a handmade resin night light with gift-ready decor detail.', $product->get_name() );
    }

    $currency     = get_woocommerce_currency();
    $availability = $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
    $schema       = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        '@id'         => get_permalink( $product->get_id() ) . '#product',
        'name'        => $product->get_name(),
        'url'         => get_permalink( $product->get_id() ),
        'description' => $description,
        'image'       => $images,
        'sku'         => $product->get_sku(),
        'brand'       => array(
            '@type' => 'Brand',
            'name'  => 'EpoLume',
        ),
    );

    if ( $product->is_type( 'variable' ) ) {
        $schema['offers'] = array(
            '@type'         => 'AggregateOffer',
            'url'           => get_permalink( $product->get_id() ),
            'priceCurrency' => $currency,
            'lowPrice'      => wc_format_decimal( $product->get_variation_price( 'min', false ), wc_get_price_decimals() ),
            'highPrice'     => wc_format_decimal( $product->get_variation_price( 'max', false ), wc_get_price_decimals() ),
            'offerCount'    => count( $product->get_children() ),
            'availability'  => $availability,
        );
    } else {
        $schema['offers'] = array(
            '@type'           => 'Offer',
            'url'             => get_permalink( $product->get_id() ),
            'priceCurrency'   => $currency,
            'price'           => wc_format_decimal( $product->get_price(), wc_get_price_decimals() ),
            'availability'    => $availability,
            'itemCondition'   => 'https://schema.org/NewCondition',
            'seller'          => array(
                '@id' => home_url( '/#organization' ),
            ),
            'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+1 year' ) ),
        );
    }

    $rating_count = (int) $product->get_rating_count();
    $average      = (float) $product->get_average_rating();

    if ( epolume_show_customer_reviews() && $rating_count > 0 && $average > 0 ) {
        $schema['aggregateRating'] = array(
            '@type'       => 'AggregateRating',
            'ratingValue' => wc_format_decimal( $average, 1 ),
            'reviewCount' => $rating_count,
            'bestRating'  => '5',
            'worstRating' => '1',
        );
    }

    epolume_output_json_ld( $schema );
}, 35 );

// Give the first product image priority without changing the visible layout.
add_action( 'wp_head', function () {
    if ( ! epolume_is_accurate_port_product() ) {
        return;
    }

    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product instanceof WC_Product ) {
        return;
    }

    $image_id = $product->get_image_id();
    if ( ! $image_id ) {
        return;
    }

    $image_url = epolume_attachment_image_url( $image_id, 'woocommerce_single' );
    if ( $image_url ) {
        $image_srcset = wp_get_attachment_image_srcset( $image_id, 'woocommerce_single' );
        $image_sizes  = '(max-width: 700px) 100vw, 700px';

        printf(
            '<link rel="preload" as="image" href="%s"%s%s fetchpriority="high">' . "\n",
            esc_url( $image_url ),
            $image_srcset ? ' imagesrcset="' . esc_attr( $image_srcset ) . '"' : '',
            $image_sizes ? ' imagesizes="' . esc_attr( $image_sizes ) . '"' : ''
        );
    }
}, 1 );

add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
    if ( is_admin() || epolume_is_accurate_port_product() ) {
        return $attr;
    }

    if ( ! ( is_shop() || is_product_taxonomy() ) ) {
        return $attr;
    }

    $class = isset( $attr['class'] ) ? (string) $attr['class'] : '';
    if ( false === strpos( $class, 'woocommerce_thumbnail' ) ) {
        return $attr;
    }

    static $priority_given = false;

    if ( ! $priority_given ) {
        $attr['fetchpriority'] = 'high';
        unset( $attr['loading'] );
        $priority_given = true;
        return $attr;
    }

    unset( $attr['fetchpriority'] );
    if ( empty( $attr['loading'] ) ) {
        $attr['loading'] = 'lazy';
    }

    return $attr;
}, 30 );

add_filter( 'wp_get_loading_optimization_attributes', function ( $loading_attrs, $tag_name, $attr ) {
    if ( 'img' !== $tag_name || is_admin() || epolume_is_accurate_port_product() ) {
        return $loading_attrs;
    }

    if ( ! ( is_shop() || is_product_taxonomy() ) ) {
        return $loading_attrs;
    }

    $class = isset( $attr['class'] ) ? (string) $attr['class'] : '';
    if ( false === strpos( $class, 'woocommerce_thumbnail' ) ) {
        return $loading_attrs;
    }

    static $grid_lcp_given = false;

    if ( ! $grid_lcp_given ) {
        $loading_attrs['fetchpriority'] = 'high';
        unset( $loading_attrs['loading'] );
        $grid_lcp_given = true;
        return $loading_attrs;
    }

    unset( $loading_attrs['fetchpriority'] );
    if ( empty( $loading_attrs['loading'] ) ) {
        $loading_attrs['loading'] = 'lazy';
    }

    return $loading_attrs;
}, 30, 3 );

add_action( 'template_redirect', function () {
    if ( is_admin() || epolume_is_accurate_port_product() || ! ( is_shop() || is_product_taxonomy() ) ) {
        return;
    }

    ob_start( function ( $html ) {
        $priority_seen = false;

        return preg_replace_callback( '/<img\b[^>]*>/i', function ( $matches ) use ( &$priority_seen ) {
            $tag = $matches[0];
            if ( ! preg_match( '/\sfetchpriority=(["\'])high\1/i', $tag ) ) {
                return $tag;
            }

            if ( ! $priority_seen ) {
                $priority_seen = true;
                return $tag;
            }

            $tag = preg_replace( '/\sfetchpriority=(["\'])high\1/i', '', $tag );
            if ( ! preg_match( '/\sloading=/i', $tag ) ) {
                $tag = preg_replace( '/\s*\/?>$/', ' loading="lazy"$0', $tag );
            }

            return $tag;
        }, $html );
    } );
}, 0 );

// Keep WooCommerce variation JSON lean on the custom product template.
add_filter( 'woocommerce_available_variation', function ( $variation_data ) {
    if ( ! epolume_is_accurate_port_product() ) {
        return $variation_data;
    }

    unset(
        $variation_data['additional_variation_images'],
        $variation_data['additional_variation_images_default'],
        $variation_data['sku'],
        $variation_data['weight'],
        $variation_data['weight_html'],
        $variation_data['dimensions'],
        $variation_data['dimensions_html']
    );

    return $variation_data;
}, 20 );

// Remove WoodMart sticky-cart and mobile toolbar assets on this template.
$epolume_remove_sticky_assets = function () {
    if ( ! epolume_is_accurate_port_product() ) {
        return;
    }

    $styles = array(
        'wd-sticky-add-to-cart',
        'wd-bottom-toolbar',
        'wd-woo-mod-quantity-overlap',
        'gateway',
        'ppcp-pwc-payment-method',
        'wd-woo-paypal-payments',
        'wd-woo-stripe',
        'wc-blocks-style',
        'wd-widget-collapse',
        'wd-scroll-top',
    );

    $scripts = array(
        'wc-zoom',
        'wc-single-product',
        'comment-reply',
        'wd-sticky-add-to-cart',
        'wd-sticky-sidebar-btn',
        'ppcp-smart-button',
        'ppcp-fraudnet',
        'wd-track-product-recently-viewed',
        'wd-widget-collapse',
        'wd-scroll-top',
        'wd-compare',
        'wd-hidden-sidebar',
    );

    foreach ( $styles as $style ) {
        wp_dequeue_style( $style );
        wp_deregister_style( $style );
    }

    foreach ( $scripts as $script ) {
        wp_dequeue_script( $script );
        wp_deregister_script( $script );
    }
};

add_action( 'wp_enqueue_scripts', $epolume_remove_sticky_assets, 99999 );
add_action( 'wp_print_styles', $epolume_remove_sticky_assets, 99999 );
add_action( 'wp_print_scripts', $epolume_remove_sticky_assets, 99999 );
add_action( 'wp_print_footer_scripts', $epolume_remove_sticky_assets, 1 );
