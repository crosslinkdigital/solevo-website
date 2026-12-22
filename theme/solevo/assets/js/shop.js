/* Shop page: add to cart and open the Shopify cart (see inc/shop.php). Tracked in GTM as
 * shop_add_to_cart and shop_view_cart. Checkout and purchases happen on Shopify. */
(function () {
	'use strict';
	function track(data) {
		(window.solevoTrack || function (d) { (window.dataLayer = window.dataLayer || []).push(d); })(data);
	}
	function cart() {
		return document.getElementById('solevo-cart');
	}

	// Called from the Add to cart button inside each product card. Shopify reads the product
	// (and the variant picked) from the event, so the event must be passed straight through.
	window.solevoShopAdd = function (event) {
		var c = cart();
		if (!c || typeof c.addLine !== 'function') return;
		c.addLine(event).showModal();
		var card = event.target.closest && event.target.closest('.solevo-product');
		var title = card ? card.querySelector('.solevo-product__title') : null;
		var price = card ? card.querySelector('.solevo-product__price') : null;
		track({
			event: 'shop_add_to_cart',
			item_name: title ? title.textContent.trim() : '',
			price_text: price ? price.textContent.trim() : '',
			page_path: window.location.pathname
		});
	};

	window.solevoShopCart = function () {
		var c = cart();
		if (!c || typeof c.showModal !== 'function') return;
		c.showModal();
		track({ event: 'shop_view_cart', page_path: window.location.pathname });
	};
})();
