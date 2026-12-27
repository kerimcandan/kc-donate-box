=== KC Donate Box ===
Contributors: kerimcandan
Tags: donate, donation, support, crypto, paypal
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add donation links and wallets with four styles, a live preview, category and page filters, optional QR images and a shortcode.

== Description ==

KC Donate Box lets you add support links and cryptocurrency wallet addresses without processing payments. New installations start without recipients.

* Select Classic, Minimal, Card or Dark and preview your content before saving.
* Display on all posts or filter by category. Choose pages separately.
* Optionally show one box after the main loop on category archives.
* Use the editor to show or hide the box on a particular post or page.
* Export settings as JSON. Review recipients and image URLs before importing.
* English, German and Turkish interface. Saved content is not automatically translated.

== External Services ==

The optional Auto QR mode embeds an image from api.qrserver.com (GOQR). When the browser loads it, the service receives the wallet URI, requested size, visitor IP address and normal request headers. QR images are not loaded in the settings preview. Use an image from your own media library or disable QR display to avoid this service. A remote uploaded image URL will contact its own host.

* [GOQR terms](https://goqr.me/legal/tos-api.html)
* [GOQR privacy](https://goqr.me/privacy-safety-security/)
* [API documentation](https://goqr.me/api/doc/create-qr-code/)

== Installation ==

1. Install and activate KC Donate Box.
2. Open Settings > KC Donate Box. Add a link or wallet, select a style and choose where the box should appear.
3. Save and verify the destination of each link and QR image.

== Frequently Asked Questions ==

= How does placement work? =

Automatic placement uses the main content of single posts and pages. The category filter uses directly assigned categories. An excluded category wins over other categories. Individual editor overrides take priority over these rules. Disabling the plugin output or password protecting the content overrides individual settings.

= Can I place the box manually? =

Use [kcdobo_donate_box] in a post or page. A manual box prevents automatic duplication in the same content. It can be used when automatic placement is off. Page and category exclusion lists and the editor's Always hide option still apply. Use [[kcdobo_donate_box]] to print the shortcode as an example.

= Which wallets are supported? =

Bitcoin, Ethereum and Litecoin use payment links. Custom schemes display an address and optional QR without creating an arbitrary browser link. Check that your QR matches the displayed address.

== Changelog ==

= 1.7.0 =
* Added four styles, live preview, category and page controls and individual overrides.
* Kept existing recipients and QR settings on upgrade. Removed personal recipients from defaults.
* Fixed payment links, repeated shortcode examples, media selection and clipboard feedback.
* Applied common validation to form and imported settings. Added German and Turkish translations.

= 1.6.4 =
* Prefix/Namespacing: Consolidated all shortcodes, option names, and admin/front CSS/JS selectors to the longer `kcdobo` scheme; removed remaining `kc_` traces.
* Asset Enqueue: Admin/front assets are loaded only via `wp_enqueue_*`. Inline `<script>` was removed; admin JS config is injected with `wp_add_inline_script( ..., 'before' )`.
* Security: Nonce validation now applies `sanitize_text_field( wp_unslash( ... ) )` before `wp_verify_nonce()`. Invalid requests fail safely.
* Admin UI: Repeater buttons and row selectors (add/remove) use the new prefix and delegated jQuery handlers.
* Uninstall: Cleans options on single-site and per-site on multisite.
* Docs: "External Services" section clarifies that only the optional "Auto" QR mode calls api.qrserver.com.

= 1.6.3 =
* Security/Hardening: Nonce validation path updated – unslash + sanitize before verification.
* Fix: Removed inline <script> output; all admin/front assets are enqueued via wp_enqueue_*.
* Fix: Settings sanitization – removing all rows now saves empty arrays instead of restoring defaults; when a section is not posted, previous values are kept.
* Docs: Added "External Services" section (QR API: what/why/when/where + ToS/Privacy links). Clarified that "Auto" QR uses api.qrserver.com.
* Dev: Switched to a longer internal prefix (kcdobo_). Removed legacy shortcodes and aliases.

= 1.6.2 =
* Fix: escape rows attribute in textarea (Plugin Check).

= 1.6.1 =
* Hardening: escape output everywhere; PHPCS/Plugin Check fixes.
* Admin JS: safer template insertion (split/join).
* Readme: short description + =5 tags; "Tested up to: 6.8".

= 1.6.0 =
* Added uninstall.php (cleans options on delete; multisite-safe).
* Moved front CSS/JS to `assets/` files (no inline JS).
* Minor admin cosmetics via `assets/css/admin.css`.

= 1.5.0 =
* Public release without emoji picker.
* Simplified crypto fields, copy button, auto/uploaded QR.

= 1.4.1 =
* Bugfix: PHP syntax in build_crypto_uri().

= 1.4.0 =
* (Internal) Emoji picker, repeatable links/cryptos, export/import, reset.

== Upgrade Notice ==
= 1.7.0 =
Export your settings first. Check visibility, wallet addresses and QR destinations after upgrading. Default appearance is Classic.
