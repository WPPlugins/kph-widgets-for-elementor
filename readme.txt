=== KPH Widgets for Elementor ===
Contributors: kanhajatthap
Tags: elementor, widgets, addons, page builder, theme builder
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

99 lightweight Elementor widgets + Theme Builder, crafted by a developer with 12 years of WordPress industry experience.

== Description ==

KPH Widgets for Elementor adds 99 powerful, lightweight widgets to the Elementor page builder, plus a Theme Builder module for custom headers, footers and archive templates.

All widgets are built natively for Elementor and include Elementor style controls for colors, spacing, typography and hover states where applicable.

**About the Author**

KPH Widgets is crafted by **Kanha Jatthap**, a WordPress industry veteran with 12 years of hands-on experience building custom themes, high-performance plugins and editorial websites for clients around the world. This plugin distills that real-world experience into clean, lightweight, production-ready code - every widget is designed to do one job exceptionally well, without bloating your site or slowing it down.

A dozen years in the trenches means the code is battle-tested, the defaults are sensible, and the features are the ones clients actually ask for - not tech-demo gimmicks. If it's in KPH Widgets, it's a widget that has earned its place in real projects.

Follow the author on GitHub: [Kanha Jatthap](https://github.com/kanhajatthap)

**Key features:**

* 99 Elementor widgets (77 core widgets plus 22 WooCommerce widgets) - Loop Grid, Loop Carousel, Data Table, Progress Bar, Feature Comparison Table, Portfolio, Tabs, Accordion, Countdown, Pricing Tables and many more
* Widget Manager - enable or disable any widget from one settings screen
* Theme Builder module - custom header, footer, archive and 404 templates
* Form widget with submissions inbox, email notifications and optional Mailchimp or webhook actions
* Stripe and PayPal payment buttons using each provider's hosted checkout
* Loop Grid with "Load on Demand" / infinite scroll support
* Fully responsive and lightweight
* Works with any Elementor theme

**Featured widgets:**

* **Loop Grid / Loop Carousel** - dynamic post grids and carousels from any post type with full query controls
* **Data Table** - label-value rows with titled card and alternating backgrounds
* **Progress Bar / Progress Tracker** - animated progress with label and percentage
* **Feature Comparison Table** - feature vs checkmark comparison
* **Share It** - share buttons with copy-link support
* **Off-Canvas** - slide-in panel with toggle and overlay
* **Theme Builder** - headers, footers, archives and 404s

== Requirements ==

* WordPress 6.5 or higher
* Elementor (free) installed and activated
* WooCommerce (optional) - required to use the 22 WooCommerce widgets

== Installation ==

1. Upload the `kph-widgets-for-elementor` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. Go to the new "KPH Widgets" menu in the admin sidebar to manage which widgets are enabled.
4. Open any page in the Elementor editor - the widgets appear under the "KPH Widgets" category.

== Frequently Asked Questions ==

= Does this require Elementor Pro? =

No. KPH Widgets works with the free version of Elementor.

= Can I disable widgets I don't use? =

Yes. Go to the KPH settings page and toggle any widget on or off.

= Is it compatible with any theme? =

Yes, the widgets work with any WordPress theme that supports Elementor.

== Third-Party Libraries ==

* [lottie-web Light](https://github.com/airbnb/lottie-web/wiki/Lottie-Light) 5.12.2 - MIT License. The SVG player and its license are bundled under `assets/js/vendor/`. The player loads when a Lottie widget has an animation source. Use keyframe animations for effects that rely on expressions.

== External services ==

The KPH Widgets settings screens use system fonts and assets served from your site. Nothing is sent to any external service until the site administrator configures and uses one of the features below. Facebook, SoundCloud, Google Maps, WhatsApp, share links, YouTube, Vimeo and Lottie are requested by the visitor's browser. Stripe, PayPal, Mailchimp and form webhooks are requested by your server.

= Facebook SDK (Meta Platforms, Inc.) =

* **Used for:** the Facebook Page, Facebook Embed, Facebook Comments and Facebook Button widgets.
* **When:** when a Facebook Page or Embed widget has a configured URL, or a Facebook Comments or Button widget is placed on a page, the browser loads the Facebook SDK from `connect.facebook.net` once per page. The SDK renders the selected Facebook feature. Comments and Button use the current page URL when the widget URL field is empty.
* **Data sent:** Meta receives the configured or current page URL and the visitor's standard browser request data, including IP address and browser user agent. Visitors interact with Facebook directly when they like or comment.
* **Terms:** https://www.facebook.com/terms
* **Privacy:** https://www.facebook.com/privacy/policy

= SoundCloud (SoundCloud Limited) =

* **Used for:** the SoundCloud widget (widgets/soundcloud.php).
* **When:** when the widget is rendered with a valid `soundcloud.com` track URL, it outputs a lazy-loaded iframe pointing to `https://w.soundcloud.com/player/` with that URL plus the widget options (visual mode, autoplay, comments, colour).
* **Data sent:** the track URL and player options chosen by the site administrator are part of the iframe request; the visitor's browser then loads the player and audio from SoundCloud (IP address, user agent). No personal data is sent by the plugin.
* **Terms:** https://soundcloud.com/terms-of-use
* **Privacy:** https://soundcloud.com/pages/privacy

= Google Maps (Google LLC) =

* **Used for:** the Google Maps widget (widgets/google-maps.php).
* **When:** when the widget is rendered, it outputs a lazy-loaded iframe to `https://maps.google.com/maps?q={address}&z={zoom}&output=embed`, using the address and zoom level set by the site administrator.
* **Data sent:** the configured address and zoom level are part of the iframe URL, plus the normal browser request data (IP address, user agent) as the visitor's browser loads the map. The widget uses the plain Maps embed only - it does not use the Google Maps JavaScript API and requires no API key.
* **Terms:** https://maps.google.com/help/terms_maps.html
* **Privacy:** https://policies.google.com/privacy

= WhatsApp (Meta Platforms, Inc.) =

* **Used for:** the WhatsApp share button of the Share It widget (widgets/share-it.php).
* **When:** only when a visitor clicks the WhatsApp button (it opens in a new tab). The plugin builds `https://api.whatsapp.com/send?text={page title} {page URL}` from the current page's title and permalink; nothing is requested before the click.
* **Data sent:** the current page title and URL (site content, no visitor data) are passed to WhatsApp inside the link, and the visitor's browser then contacts WhatsApp directly. The plugin sends no data to WhatsApp on its own.
* **Terms:** https://www.whatsapp.com/legal/terms-of-service
* **Privacy:** https://www.whatsapp.com/legal/privacy-policy

= Other share links (Share It widget) =

The same widget also offers Facebook, X, LinkedIn, Telegram and Pinterest share links, built the same way (current page URL and title inside the link) and opened only when the visitor clicks them. The widget additionally offers an Email (`mailto:`) and a Copy Link button, which contact no service.

* Facebook: Terms https://www.facebook.com/terms - Privacy https://www.facebook.com/privacy/policy
* X (the share link is built on `twitter.com/intent/tweet`): Terms https://x.com/tos - Privacy https://x.com/en/privacy
* LinkedIn: Terms https://www.linkedin.com/legal/user-agreement - Privacy https://www.linkedin.com/legal/privacy-policy
* Telegram: Terms https://telegram.org/tos - Privacy https://telegram.org/privacy
* Pinterest: Terms https://www.pinterest.com/about/legal/terms-of-service/ - Privacy https://policy.pinterest.com/en/privacy-policy

= YouTube and Vimeo (Google LLC / Vimeo, Inc.) =

* **Used for:** the Video and Video Playlist widgets, when the site administrator picks a YouTube or Vimeo source.
* **When:** when the widget is rendered, it outputs a lazy-loaded iframe to `https://www.youtube-nocookie.com/embed/{video id}` or `https://player.vimeo.com/video/{video id}` with the player parameters chosen in the widget.
* **Data sent:** the video ID and player parameters are part of the iframe URL, plus the normal browser request data (IP address, user agent) when the visitor's browser loads the player. The plugin sends no data beyond that.
* **YouTube Terms:** https://www.youtube.com/t/terms - **YouTube Privacy:** https://policies.google.com/privacy
* **Vimeo Terms:** https://vimeo.com/legal/ - **Vimeo Privacy:** https://vimeo.com/legal/privacy/policy

= Lottie animation URLs =

* **Used for:** loading animation JSON and any assets referenced by it in the Lottie widget.
* **When:** the browser requests the animation when the widget renders with a configured source. URLs and referenced assets can point to servers selected by the site administrator or animation author.
* **Data sent:** the requested file paths and standard browser request data, such as IP address and user agent. The hosting provider's own terms and privacy policy apply.

= Stripe (Stripe, Inc.) =

* **Used for:** the Stripe Payment Button widget.
* **When:** only after the site administrator saves Stripe API keys in the Payments section of the KPH Widgets settings page, and only when a visitor clicks a Stripe Payment Button. Your server then creates a Checkout Session at `https://api.stripe.com/v1/checkout/sessions` and redirects the visitor to Stripe's hosted checkout page.
* **Data sent:** your Stripe secret key (for authentication), the payment amount, currency, item description and the success and cancel return URLs on your site. Card and billing details are entered by the visitor on Stripe's own page and never pass through your site.
* **Terms:** https://stripe.com/legal/ssa
* **Privacy:** https://stripe.com/privacy

= PayPal (PayPal Holdings, Inc.) =

* **Used for:** the PayPal Payment Button widget.
* **When:** only after the site administrator saves PayPal REST API credentials in the Payments section of the KPH Widgets settings page, and only when a visitor clicks a PayPal Payment Button and returns from PayPal. Your server requests an access token, creates an order, then reads and captures that order at `https://api-m.paypal.com` (or `https://api-m.sandbox.paypal.com` in test mode).
* **Data sent:** your PayPal client ID and secret (for authentication), the payment amount, currency, item description, the return and cancel URLs on your site, and the PayPal order ID. Payment details are entered by the visitor on PayPal's own page.
* **Terms:** https://www.paypal.com/legalhub/useragreement-full
* **Privacy:** https://www.paypal.com/myaccount/privacy/privacyPrivacyStatement

= Mailchimp (The Rocket Science Group LLC / Intuit Inc.) =

* **Used for:** the optional Mailchimp action of the Form widget.
* **When:** only after the site administrator saves a Mailchimp API key under KPH Widgets > Submissions and enables the Mailchimp action on a form. Each time a visitor submits that form, your server adds or updates the subscriber at `https://{datacenter}.api.mailchimp.com/3.0/`.
* **Data sent:** your Mailchimp API key (for authentication), the audience ID, the submitted email address and the form fields the administrator mapped to Mailchimp merge fields (for example first and last name). New subscribers are added as "pending" so Mailchimp asks them to confirm.
* **Terms:** https://mailchimp.com/legal/terms/
* **Privacy:** https://www.intuit.com/privacy/statement/

= Form webhooks (URL chosen by the site administrator) =

* **Used for:** the optional Send Webhook action of the Form widget.
* **When:** only when the site administrator enables Send Webhook and enters a webhook URL on a form. Each time a visitor submits that form, your server sends a JSON POST request to that URL.
* **Data sent:** the form name, page and widget IDs, and every submitted field value. The receiving service is chosen by the site administrator, and that service's own terms and privacy policy apply.

Other widgets (for example Social Icons, Button, Icon List and Link in Bio) only print the URLs entered by the site administrator as ordinary links; the plugin makes no request to them.

== Screenshots ==

1. 99 free widgets: pricing, countdown, testimonials, image boxes and more.
2. KPH widgets inside the Elementor editor.
3. Style controls for a widget in Elementor.
4. Theme Builder for your own header, footer and other templates.
5. Carousel widget with arrows and dots.
6. Product widgets for WooCommerce.
7. Form widget with text, email, select and message fields.
8. Layouts that fit desktop and mobile.
9. Widget manager to turn off widgets you do not need.

== Changelog ==

= 1.1.1 =
* Fixed carousel dots covering the text of the slides on some pages.

= 1.1.0 =
* Initial public release with 99 widgets and Theme Builder module.
