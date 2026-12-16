=== Price Markup for WooCommerce ===
Contributors: peterstavrou
Tags: woocommerce, pricing, price markup, product pricing, square
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: woocommerce
Tested up to: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Apply a percentage markup to your WooCommerce product prices without changing your saved prices.

== Description ==

Need to recover costs or keep a consistent retail margin without manually updating every product? Price Markup for WooCommerce applies one customer-facing percentage markup to WooCommerce product prices, while your saved catalogue prices stay unchanged.

Set the percentage once in WooCommerce > Price Markup for WooCommerce. The plugin applies it to simple products, variations, regular prices and sale prices, then rounds each adjusted price up to the nearest five cents for clean checkout totals.

For stores using a compatible Square modifier plugin, the same markup can also apply to modifier extras.

= Key benefits =

* Set one consistent percentage markup across your WooCommerce catalogue.
* Keep your original product prices intact for reporting and future pricing decisions.
* Cover margin adjustments across products, variations and sale prices automatically.
* Round customer-facing prices up to the nearest five cents.
* Apply the same rule to compatible Square modifier extras.

= How it works =

1. Open WooCommerce > Price Markup for WooCommerce.
2. Enter a markup percentage from 0 to 100.
3. Save your setting. Updated customer-facing prices apply across your store.

New installations start at 0%, so your prices do not change until you choose a markup percentage.

== Screenshots ==

1. Price Markup for WooCommerce settings page.

== Installation ==

1. Upload the `price-markup-for-woocommerce` folder to `/wp-content/plugins/`.
2. Activate Price Markup for WooCommerce.
3. Go to WooCommerce > Price Markup for WooCommerce.
4. Enter the markup percentage and save.

== Frequently Asked Questions ==

= Does this change my saved product prices? =

No. The plugin adjusts prices shown to customers and used in the cart. Your stored product prices are unchanged.

= How are prices rounded? =

The adjusted price is always rounded up to the nearest five cents.

= Does the markup apply to sale and variation prices? =

Yes. It applies to customer-facing regular, sale and variation prices.

= Can I use this with Square modifier extras? =

Yes, when your compatible Square modifier plugin supports the integration filter used by Price Markup for WooCommerce.

= What does a 10% markup look like? =

For example, a $19.99 product price becomes $22.00 after a 10% markup and rounding up to the nearest five cents.
