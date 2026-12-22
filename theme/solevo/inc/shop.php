<?php
/**
 * Shop: Solevo products from Shopify, shown on solevo.com.au, paid through Shopify checkout.
 *
 *   [solevo_shop]   Product grid + cart from the Shopify store in Settings > Solevo.
 *
 * Uses Shopify's Storefront Web Components (https://shopify.dev/docs/api/storefront-web-components):
 * one script from Shopify's CDN, no plugin, no API token. Products, prices, photos and stock
 * are managed in Shopify and update here by themselves. Nothing loads until the store domain
 * is filled in, and the script only loads on the page that holds the shortcode.
 *
 * dataLayer events (GTM): shop_add_to_cart, shop_view_cart. Purchases happen on Shopify's
 * checkout, so they are tracked in Shopify (Google & YouTube app), not here.
 *
 * @package Solevo
 */

defined( 'ABSPATH' ) || exit;

/** The store as https://name.myshopify.com, or '' when not set up. */
function solevo_shop_domain() {
	$domain = strtolower( trim( solevo_opt( 'shop_domain' ) ) );
	$domain = preg_replace( '#^https?://#', '', $domain );
	$domain = rtrim( $domain, '/' );
	if ( '' === $domain ) {
		return '';
	}
	if ( false === strpos( $domain, '.' ) ) {
		$domain .= '.myshopify.com'; // Store name typed on its own.
	}
	return preg_match( '/^[a-z0-9-]+\.myshopify\.com$/', $domain ) ? 'https://' . $domain : '';
}

add_shortcode( 'solevo_shop', function () {
	$domain = solevo_shop_domain();
	if ( ! $domain ) {
		$out = '<div class="solevo-shop solevo-shop--soon"><p>Our online shop is on its way. In the meantime, ask at reception to buy in the clinic.</p></div>';
		if ( current_user_can( 'edit_pages' ) ) {
			$out .= solevo_admin_hint( 'Shop: enter the Shopify store address (name.myshopify.com) in Settings > Solevo, and optionally a collection handle, to show the products here.' );
		}
		return $out;
	}

	wp_enqueue_script( 'shopify-storefront', 'https://cdn.shopify.com/storefront/web-components.js', array(), null, array( 'in_footer' => true ) );
	wp_enqueue_script( 'solevo-shop', SOLEVO_URI . '/assets/js/shop.js', array( 'shopify-storefront' ), SOLEVO_VERSION, array( 'in_footer' => true ) );

	$collection = sanitize_title( solevo_opt( 'shop_collection' ) );

	// One product card. Rendered by Shopify's components once the product data has loaded.
	$card = '<article class="solevo-product">'
		. '<div class="solevo-product__media"><shopify-media query="product.selectedOrFirstAvailableVariant.image" width="600" height="600"></shopify-media></div>'
		. '<h3 class="solevo-product__title"><shopify-data query="product.title"></shopify-data></h3>'
		. '<p class="solevo-product__price"><shopify-money query="product.selectedOrFirstAvailableVariant.price"></shopify-money></p>'
		. '<shopify-variant-selector></shopify-variant-selector>'
		. '<button type="button" class="solevo-product__add wp-element-button" onclick="solevoShopAdd(event)" shopify-attr--disabled="!product.selectedOrFirstAvailableVariant.availableForSale">Add to cart</button>'
		. '</article>';

	$list = '<shopify-list-context type="product" query="%s" first="48"><template>' . $card . '</template>'
		. '<div class="solevo-shop__loading" shopify-loading-placeholder>Loading products&hellip;</div></shopify-list-context>';

	if ( $collection ) {
		$grid = sprintf(
			'<shopify-context type="collection" handle="%s"><template>%s</template></shopify-context>',
			esc_attr( $collection ),
			sprintf( $list, 'collection.products' )
		);
	} else {
		$grid = sprintf( $list, 'products' );
	}

	return sprintf(
		'<div class="solevo-shop">'
		. '<shopify-store id="solevo-store" store-domain="%s" country="AU" language="EN"></shopify-store>'
		. '<div class="solevo-shop__bar"><button type="button" class="solevo-shop__cart-btn" onclick="solevoShopCart()">View cart</button></div>'
		. '<div class="solevo-shop__grid">%s</div>'
		. '<p class="solevo-shop__note">Secure checkout by Shopify.</p>'
		. '<shopify-cart id="solevo-cart"></shopify-cart>'
		. '</div>',
		esc_url( $domain ),
		$grid
	);
} );

/**
 * One-off: create a draft "Shop" page holding the shortcode, so it is ready to review and
 * publish. Never touches an existing /shop page and never publishes anything.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'solevo_shop_page_created' ) || ! current_user_can( 'publish_pages' ) ) {
		return;
	}
	update_option( 'solevo_shop_page_created', 1, false );
	if ( get_page_by_path( 'shop', OBJECT, 'page' ) ) {
		return;
	}
	wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'draft',
		'post_title'   => 'Shop',
		'post_name'    => 'shop',
		'post_excerpt' => 'Solevo merchandise and the equipment we use in the studio.',
		'post_content' => "<!-- wp:paragraph -->\n<p>Solevo merchandise and the equipment we use in the studio. Pay securely online.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[solevo_shop]\n<!-- /wp:shortcode -->",
	) );
} );
