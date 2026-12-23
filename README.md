# Plandalf for Typecho

Add a Buy button to open a Checkout, let visitors pay in an inline Checkout or show time remaining with a Deadline timer. Sellers need a Plandalf account. Free for your first $2k in sales.

Visitors load the script /js/plandalf-sdk.js asynchronously from your Plandalf host over HTTPS once on pages with elements, or throughout the site if you select Load on every page. No API keys or server requests to Plandalf. See https://plandalf.com/docs/help/troubleshooting#csp for restrictive policies.

Setup guide with screenshots: https://plandalf.com/docs/websites/typecho

## Install

Extract [Plandalf-1.0.0.zip](https://github.com/plandalf/typecho-plandalf/releases/download/v1.0.0/Plandalf-1.0.0.zip) under usr/plugins. As administrator activate Plandalf under Plugins and open its settings. Use PHP 8.0 or later.

## Use

Paste one tag per paragraph in a page or post. Tags in comments stay as text.

    [plandalf-checkout link="course" label="Buy now" frame="modal" align="center" size="standard" class="plandalf-buy" timer="spring"]
    [plandalf-embed link="course" mode="live"]
    [plandalf-timer timer="spring" frame="bar"]

Plandalf host defaults to admin.plandalf.dev. Enter only a hostname ending in .plandalf.dev. Deadline timers need your shop's own host. Default mode is Live. Load on every page is off initially.

Mode (omit for site default, live or test). Add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.

Use a Checkout link (last path segment) or slug for buttons and inline Checkouts. A Timer slug is required for a Deadline timer and optional on a button. Use letters, digits, underscores and hyphens in slugs. Set Button text with label and CSS class with class.

- Opens as (frame) modal Centred box, slideout Panel from the side, bottom Sheet from the bottom, fullscreen Full screen.
- Shows as (timer frame) inline In the page, bar Floating bar, banner Strip at the top of the page.
- Checkout size (size) standard Standard, compact Compact, wide Wide, fullscreen Full screen.
- Alignment (align) left Left, center Centre, right Right.

Remove the tags before deactivating and deleting the plugin to avoid showing them as text. Clear any external page cache after changes.

Tested with php84 test.php and Typecho 1.3.0 on PHP 8.4.19 and SQLite: enabling, saving settings, writing pages and disabling in the admin, with public pages in Chrome at 1280 and 390 pixels. No test payment was made. GPL-2.0.
