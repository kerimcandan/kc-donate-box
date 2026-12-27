# KC Donate Box

Add a donation box to WordPress posts, pages and category archives. Readers can follow a support link, open a wallet app or copy a wallet address. Payments take place with the provider or wallet the reader chooses.

[Download 1.7.0 for WordPress](https://downloads.wordpress.org/plugin/kc-donate-box.1.7.0.zip) · [WordPress.org](https://wordpress.org/plugins/kc-donate-box/) · [Changelog](readme.txt) · [Support](https://wordpress.org/support/plugin/kc-donate-box/)

**WordPress** 6.0 or later, tested through 7.2 · **PHP** 7.4 or later · [GPL-2.0-or-later](LICENSE)

## Set up your first box

1. In WordPress, open **Plugins → Add New Plugin**, search for **KC Donate Box**, then install and activate it. To install the ZIP linked above, choose **Upload Plugin** instead.
2. Open **Settings → KC Donate Box** and check **Enable donation box**.
3. Choose **Add link** for a support page or **Add wallet** for a cryptocurrency address. Enable the entry. A new installation has no recipients, so the public box stays hidden until you add one.
4. Choose **Classic**, **Minimal**, **Card** or **Dark**. Edit the title and message while watching the live preview.
5. Save changes. Open a published post and check every payment destination, including any QR codes.

The interface is available in English, German and Turkish. You can write the title, message and button labels in any language.

## Choose where the box appears

| Goal | Setting |
| --- | --- |
| Show a box below articles in specific categories | Enable **Single posts** and choose **Post categories → Only selected**. |
| Keep the box off legal and contact pages | Choose **Pages → All except selected** and select those pages. |
| Add one box below a category archive | Enable **One box after the category listing**. The category filter applies here too. |
| Make an exception for one post or page | In the editor, choose **Always show** or **Always hide** under **KC Donate Box**. |

The filter checks categories assigned directly to the post. If you exclude a category, a post in that category stays hidden even when it also belongs to an allowed category. The editor setting overrides these filters. Disabling the box globally or requiring a password to view the content takes priority.

### Place a box inside an article

Paste this into a WordPress **Shortcode** block where you want the box to appear.

```text
[kcdobo_donate_box]
```

This is the only shortcode registered in 1.7.0. Replace any older examples with it. A shortcode in the content prevents a second automatic box at the end. You can turn off automatic insertion and still use the shortcode. Explicit exclusions and **Always hide** still apply.

To display the shortcode itself in a tutorial, type `[[kcdobo_donate_box]]`.

## Wallets and QR privacy

Bitcoin, Ethereum and Litecoin addresses can open a wallet app. You can also display a custom wallet address and enable a copy button for each wallet.

| QR mode | What happens when the page loads |
| --- | --- |
| **Do not show** | The plugin displays the wallet without a QR image. |
| **Uploaded image** | The browser loads the image from the configured URL. Choose a file hosted on your site to keep the request local. |
| **Auto (qrserver.com)** | When the browser requests the image, the service receives the wallet URI, image size, visitor IP address and normal request headers. |

The settings preview skips QR images. On the public page, scan each image and check the destination against the displayed wallet address.

[QR API documentation](https://goqr.me/api/doc/create-qr-code/) · [Terms](https://goqr.me/legal/tos-api.html) · [Privacy](https://goqr.me/privacy-safety-security/)

## Upgrading from 1.6.4

Copy the JSON under **Export / Import** before updating. Version 1.7.0 keeps existing recipients and QR settings and starts with **Classic**. Review the new page and category rules after the update.

When importing settings from another site, verify the recipients, image URLs and selected pages and categories. WordPress IDs can differ between sites. Deleting the plugin through WordPress removes its settings and individual visibility overrides.

[Report a bug on GitHub](https://github.com/kerimcandan/kc-donate-box/issues)
