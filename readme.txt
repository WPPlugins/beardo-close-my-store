=== Beardo Close My Store: vacation and holiday mode for WooCommerce ===
Contributors: beardotools
Donate link: https://beardo.tools/donate/
Tags: woocommerce, vacation mode, holiday mode, close store, store notice
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Close your WooCommerce store for a vacation or holiday without hiding it. Visitors can browse, checkout is paused, and they are told when you reopen.

== Description ==

**Take time off without taking your store offline.**

Going on vacation, closing for a holiday, or catching up on orders? Beardo Close My Store pauses ordering on your WooCommerce store while everything else stays up. Visitors can still browse your products, a clear notice tells them you are closed and when you reopen, and the store opens again by itself at the time you set.

Your pages stay online, so search engines keep seeing them. Nothing is removed from a visitor's cart, so they can check out as soon as you are back.

= Close on a schedule, or close right now =

* **Scheduled closure.** Set a start and an end date and time. The store closes and reopens by itself.
* **Close now button.** One button closes the store straight away. It stays closed until you reopen it.
* **Always on time.** Whether the store is open is worked out from the clock on every page load, not by a scheduled task that can run late or not at all.
* **Your timezone.** Dates are entered in your site's timezone, and the Status tab shows the site's current time next to the next change, so a wrong timezone setting is easy to spot.

= Visitors can browse, but not order =

* Products stay visible. Add to cart and checkout are paused on the classic checkout and on the Cart and Checkout blocks.
* Orders are refused by the server, not just hidden from view.
* Carts are kept, ready for when you reopen.
* Subscriptions that your payment processor bills by itself keep renewing. Only new purchases are paused.
* Customers can still pay for an order they have already placed.

= Tell visitors clearly =

* **Banner** at the top of every page while you are closed.
* **Pop-up notice** shown once per visit.
* Switch each one on or off, and write your own message. One message for a scheduled closure, another for when you close by hand.
* Put the dates in your message with `{start_date}`, `{end_date}` and `{reopen_date}`.
* Notices follow your theme's colours. You can also set the background, text and button colours yourself.
* **Shortcodes** to place the notice where you want it: `[close_my_store_notice]` shows the current notice, and `[close_my_store_status]` shows "Open" or "Closed" (with your own wording: `[close_my_store_status open="Taking orders" closed="Back soon"]`).

= Built for your team =

* Choose which roles can manage closures. Shop managers can by default, not only administrators.
* An Open or Closed badge in the admin bar.
* A dashboard widget that shows the store's state, with the close and reopen button.

= Works with your setup =

* **Page caches.** Notices are checked live, so a cached page is corrected in the visitor's browser, and the page cache is cleared each time the store closes or reopens. Supported: WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache and Powered Cache.
* **Multisite.** Activate it for a whole network and every store keeps its own closures, notices and access.
* **WooCommerce features.** Compatible with High-Performance Order Storage (HPOS) and the Cart and Checkout blocks.
* **Keyboard friendly.** The pop-up notice is a native browser dialog: it closes with the Escape key or its OK button, and it is labelled for screen readers.
* **Private.** The plugin makes no external requests. No tracking, no account, no API key.

= Close My Store Pro =

Everything above is free, with nothing locked or time-limited. The free plugin handles the closure. **Close My Store Pro** is a separate add-on that handles the run-up and the return. It also suits stores that close often, sell some products all year round, or run several stores on one network.

**Notices before and after a closure**

* **Closing soon notice.** Tell visitors about a closure before it starts, so they can order in time. You choose how many days ahead.
* **We are back notice.** Tell visitors you have reopened, for as many days as you choose.
* **Countdown to reopening.** Show the time left inside any notice, or anywhere on your site with a shortcode.

**More scheduling**

* **Closures that repeat every year.** Set Christmas once and it comes back on the same dates each year.
* **Preview a future date.** See your store as it will look at a date and time you pick. Only you see the preview.

**More control**

* **Keep some products on sale.** Choose products and categories that can still be bought during a closure, such as gift cards or downloads.
* **A different message for each closure.**
* **Ready-made color sets.** Apply one in a click, then fine-tune it.
* **Change log.** A record of who closed, reopened or changed what, and when.

**For multisite networks**

* **Overview of all stores.** One network screen that lists every store, whether it is open, and when it next changes.
* **Close or reopen every store at once.** An emergency switch for the whole network. Each store's own schedule is left untouched.
* **Network default roles and starter settings.** Set the allowed roles once for all stores, and give new stores a ready-made set of notices.

= Free and Pro compared =

**Closing your store**

* Free and Pro: Close now button, browse-only mode, carts are kept, processor-billed subscriptions keep renewing, works with page caches.
* Pro only: keep some products on sale.

**Scheduling**

* Free and Pro: scheduled closures, as many as you like.
* Pro only: closures that repeat every year, preview a future date.

**Notices and design**

* Free and Pro: banner and pop-up notice while closed, shortcodes, your own colours.
* Pro only: closing soon notice, we are back notice, countdown to reopening, ready-made colour sets, a different message for each closure.

**Your team**

* Free and Pro: choose who can manage closures, admin bar badge and dashboard widget.
* Pro only: change log.

**Multisite networks**

* Free and Pro: separate settings for every store.
* Pro only: overview of all stores, close or reopen every store at once, network default roles and starter settings.

**Where to buy:** Close My Store Pro is sold at [beardo.tools](https://beardo.tools/). Install it next to this plugin. Your closures and settings stay as they are.

= Support and documentation =

* Get help: [help.beardo.tools](https://help.beardo.tools)
* Free plugin questions and bug reports: the Support tab on this page
* Learn more and get Pro: [beardo.tools](https://beardo.tools/)

= Part of the Beardo.Tools family =

Beardo Close My Store is one of a set of lightweight, security-first WordPress plugins from Beardo.Tools. Each does one job well, follows WordPress coding standards, and ships with a test suite.

== External Services ==

This plugin makes no external HTTP requests. Closures and settings are stored in your own WordPress database. No data is sent to any third-party service, and no tracking, telemetry or analytics of any kind is collected.

The "Free vs Pro" tab contains a plain link to beardo.tools. Nothing is loaded from that site.

== Installation ==

1. Install and activate WooCommerce.
2. In **Plugins > Add New**, search for "Beardo Close My Store" and install it, or upload the `beardo-close-my-store` folder to `/wp-content/plugins/`.
3. Activate the plugin. On a multisite network you can activate it for one store or for the whole network.
4. Go to **WooCommerce > Close My Store**.
5. Press **Close now**, or open the **Schedule** tab and set a start and an end.

Requirements: WordPress 6.5 or later, WooCommerce 9.0 or later, PHP 8.0 or later.

== Frequently Asked Questions ==

= Does closing the store hide it or take it offline? =

No. Every page stays online and products stay visible. Only ordering is paused: the add to cart buttons go, and checkout is refused with your closed message.

= What happens to items already in a visitor's cart? =

They stay there. Nothing is removed from any cart, so the visitor can check out as soon as you reopen.

= Does the store reopen by itself? =

Yes, for a scheduled closure. It reopens at the end date and time you set. A store closed with the **Close now** button stays closed until you press **Reopen now**.

= Can I reopen before a scheduled closure ends? =

Yes. While a scheduled closure is running, the Status tab and the dashboard widget show **Reopen the store now**. One press opens the store and skips the rest of that closure. Your schedule is not changed and later closures still apply. If you pressed it by mistake, **Go back to the schedule** closes the store again until the closure ends.

= Does it depend on WP-Cron? =

No. Whether the store is open is worked out from the clock on every page load, so a closure starts and ends on time even on a quiet site or one where scheduled tasks run late.

= Does it work with a page cache? =

Yes. The page cache is cleared each time the store closes or reopens (WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache and Powered Cache). On top of that, every page checks the store's state live and corrects itself if the cache served an older copy. If an add to cart button does slip through on a cached page, the server still refuses the order.

= Does it work with the Cart and Checkout blocks? =

Yes. Ordering is paused on the classic shortcode checkout and on the Cart and Checkout blocks. The plugin is also compatible with High-Performance Order Storage (HPOS).

= Will my subscriptions still renew while the store is closed? =

Subscriptions that your payment processor bills by itself keep renewing, because the plugin does not touch them. Renewals that a subscriptions plugin creates on your own site have not been tested with this plugin. New subscription sign-ups are paused like any other purchase.

= Can a customer still pay for an order they already placed? =

Yes. The pay-for-order page stays open during a closure.

= Who can close the store? =

Administrators and shop managers by default. On the **Settings** tab you choose which roles can manage closures. No capability is added to any role, so there is nothing to clean up afterwards.

= Can I change the message and the colors? =

Yes. On the **Notices** tab you write the message for a scheduled closure and for a manual close, choose whether the banner and the pop-up notice are shown, and set the background, text and button colours. Left unset, the notices follow your theme.

= How many closures can I schedule? =

As many as you like, so you can plan the whole year. Closures that overlap are treated as one closure.

= Does it work on multisite? =

Yes. Activate it for a single store or for the whole network. Every store has its own closures, notices and access. A network screen with all stores and a switch to close them all at once are part of Close My Store Pro.

= Is anything in the free plugin locked? =

No. Every feature of the free plugin is fully working, with no licence key and no time limit. Pro is a separate add-on that you install next to it.

= Where do I get Close My Store Pro? =

At [beardo.tools](https://beardo.tools/). The **Free vs Pro** tab in the plugin lists what each edition does.

= Where do I get help? =

At [help.beardo.tools](https://help.beardo.tools), or on the Support tab of this page for the free plugin.

= What happens when I delete the plugin? =

Its closures and settings are removed from every site. If you would rather keep them, switch that on in the **Settings** tab before you delete the plugin.

== Screenshots ==

1. A closed store: visitors can still browse, with a banner on every page and a pop-up notice shown once per visit
2. Status: whether the store is open, why, when it next changes, and the Close now button
3. Schedule: set a start and an end, and the store closes and reopens by itself
4. Notices: switch the banner and pop-up notice on or off, write your own messages and set the colours
5. Settings: choose which roles can manage closures

== Changelog ==

= 0.3.0 =
* Added: "Reopen the store now" on the Status tab and the dashboard widget while a scheduled closure is running. It skips the rest of that closure without changing your schedule, and "Go back to the schedule" undoes it.
* Changed: you can schedule as many closures as you like.
* Fixed: the classic and block checkout pages now show the closed message (or redirect a mixed cart back to the cart) instead of displaying a checkout form that cannot be submitted, while keeping pay-for-order endpoints open.
* Fixed: add-to-cart validation reliably checks the selected variation across supported WooCommerce hook signatures.
* Improved: clearer dates, action spacing, and wording on the Schedule and Notices admin screens.
* Added: automated release checks, JavaScript linting, and distribution tooling.

= 0.2.2 =
* Fixed: add-to-cart validation checks the selected variation when present.
* Improved: accessibility across the admin screens, banner, and pop-up notice (focus handling, ARIA associations, contrast, and screen-reader labels), and retained form values when a closure save is rejected.

= 0.2.1 =
* Added: an add-on can make the Notices row and wording of its own phases read-only (filter `btcs_readonly_notice_phases`). The free plugin's own notices are always editable.

= 0.2.0 =
* Changed: the "closing soon" and "we are back" notices and the countdown to reopening are now part of the Pro add-on. The free plugin shows its banner and pop-up notice while the store is closed.
* Changed: the standard closed message no longer mentions a countdown. A {countdown} code left in a message is removed when Pro is not active.
* Added: a dashboard widget showing whether the store is open, with the close and reopen button.
* Added: a "Free vs Pro" tab that lists what each edition does. Nothing in the free plugin is locked.
* Improved: a page left open checks the store's state again at the moment it is due to change.
* Tested up to WordPress 7.1.

= 0.1.0 =
* First version.
