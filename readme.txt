=== ForgeHub Sticky Cart ===
Contributors: wpforgehub
Tags: woocommerce, sticky cart, add to cart, mobile conversion, product bar
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Instant sticky add-to-cart bar for WooCommerce product pages with mobile scroll trigger, AJAX variations, stock badge, and sale countdown.

== Description ==

**ForgeHub Sticky Cart** keeps your product title, price, and Add to Cart button within thumb reach as shoppers scroll down WooCommerce product pages—turning mobile browsers into buyers with zero external scripts.

When shoppers scroll past product photos and reviews on mobile devices, scrolling all the way back up creates friction. ForgeHub Sticky Cart slides in a lightweight, WCAG 2.1 AA high-contrast bar at the exact scroll offset you choose.

### Key Features (Free Version)
* **Mobile Scroll-Triggered Sticky Bar**: Appears smoothly on mobile viewports once shoppers scroll past your configured pixel offset.
* **Product Title, Price & Thumbnail**: Keeps key buying context visible while browsing long descriptions and reviews.
* **One-Tap AJAX Add to Cart**: Adds simple products directly to the WooCommerce cart without page reloads and refreshes cart fragments automatically.
* **Smart Variable Product Support**: Smooth-scrolls shoppers directly to the variation selector on variable products.
* **Full Color & Label Customization**: Customize bar background, text, button background, button text, scroll offset, out-of-stock hiding, and CTA text with an instant live preview.
* **Zero Bloat & WCAG 2.1 AA Ready**: Pure vanilla JavaScript, local CSS with `filemtime()` cache busting, `aria-live="polite"` feedback, and zero external APIs.

### Pro Features (Separate Commercial Plugin)
Need desktop coverage, in-bar variation pickers, or urgency badges? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/sticky-cart/) and is not bundled in this free plugin:
* **Desktop & Mobile Placement (Top or Bottom)**: Show the sticky bar on desktop, mobile, or both, pinned to the top or bottom of the screen.
* **In-Bar AJAX Variation Selector**: Let shoppers choose size/color variations directly inside the sticky bar and add to cart via AJAX without scrolling back up.
* **Live Stock Counter Badge**: Display a real-time low-stock badge (e.g. "Only 4 left in stock") when inventory falls below your threshold.
* **Live Sale Countdown Timer**: Show a ticking countdown timer for scheduled WooCommerce product sales.

== Installation ==

1. Upload the `forgehub-sticky-cart` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Sticky Cart** to configure scroll offset, button label, and colors.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes, ForgeHub Sticky Cart works on WooCommerce single product pages. If WooCommerce is inactive, it remains safely idle without errors.

= Does it slow down mobile product pages? =
No. Assets load exclusively on single product pages (`is_product()`) with zero third-party libraries or external requests.

= What happens on out-of-stock products? =
By default, the sticky bar automatically hides on out-of-stock products (configurable in Settings).

= Does it support variable products? =
Yes. In Free, tapping the CTA smoothly scrolls to the product's variation form. In Pro, shoppers can pick variations and add to cart directly inside the sticky bar via AJAX.

== Screenshots ==

1. ForgeHub Sticky Cart settings panel with live bar preview, scroll trigger offset, product display toggles, and WCAG-ready color controls.

== Changelog ==

= 1.0.0 =
* Initial stable release with mobile scroll-triggered sticky Add-to-Cart bar, AJAX add-to-cart, live admin preview, color customization, and Pro desktop/top-bottom placement, in-bar AJAX variation selector, live stock badge, and sale countdown timer.
