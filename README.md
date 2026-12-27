# KC Donate Box

A WordPress donation panel for posts, pages and category archives. Version 1.7.0. Requires PHP 7.4 and WordPress 6.0 or later.

- Choose Classic, Minimal, Card or Dark in **Settings → KC Donate Box**. The preview does not load wallet QR images.
- Add your own links and wallets. New installations and resets contain no recipients.
- Choose all, selected or excluded categories and pages. An excluded category hides a post even if it also belongs to an allowed category. A category archive can have one box after its main loop.
- Override automatic placement in the post or page editor. The global switch and password protection take precedence.
- Place `[kcdobo_donate_box]` manually. For documentation, write `[[kcdobo_donate_box]]`.
- English, German and Turkish interface. Your title, message and link labels are editable content and are not translated automatically.

Existing 1.6.4 settings stay in `kcdobo_options`. Classic is used until a style is selected. Export before updating or resetting. Check every recipient and QR image before saving an import. Page and category IDs belong to one site.

See [readme.txt](readme.txt) for QR privacy, compatibility and release notes.
[WordPress.org](https://wordpress.org/plugins/kc-donate-box/) · [Source](https://github.com/kerimcandan/kc-donate-box) · GPL-2.0-or-later
