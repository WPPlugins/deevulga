=== Deevulga ===
Contributors: deevulga
Tags: ads, advertising, monetization, banner, anuncios
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Monetize your site with Deevulga, a Brazilian ad network: 70% revenue share and Pix payouts from R$ 20.

== Description ==

Deevulga is a self-serve ad network for Brazilian websites and blogs. Advertisers buy viewable impressions, and publishers receive 70% of the media revenue generated on their sites, with payouts via Pix starting at R$ 20.

This plugin places your Deevulga ad zones on your WordPress site without editing your theme:

* **Automatic placement in posts:** one zone after the paragraph you choose and one at the end of each post.
* **Shortcode:** `[deevulga zone="z_..."]` to place a zone anywhere.
* **Widget:** "Deevulga: ad zone" for sidebars and footers.
* **Lightweight:** the ad tag loads asynchronously and only on pages that have a zone.
* **Consent (LGPD):** optionally wait for the visitor's answer to your cookie banner before showing ads. Works with consent plugins compatible with IAB TCF v2.
* **Site verification:** paste the code from the dashboard and the plugin adds the verification meta tag to your home page.
* **Passback:** when there is no Deevulga ad for a zone, the code you set in the dashboard (for example, Google AdSense) is shown instead. An optional backup code in the plugin settings is shown if the network does not answer within 2 seconds.

You need a free publisher account at [deevulga.com.br](https://deevulga.com.br/monetizar-site?utm_source=wordpress.org&utm_medium=plugin&utm_campaign=readme) with your site approved.

= Em português =

Plugin oficial da Deevulga, rede de anúncios para sites brasileiros. Coloca seus anúncios automaticamente dentro e no fim dos posts, com shortcode e widget. Você recebe 70% da receita de mídia gerada no seu site e saca via Pix a partir de R$ 20. O plugin já vem traduzido para português do Brasil.

== External services ==

This plugin connects to the Deevulga ad network to show ads. It is required for the plugin to work, and it only happens on pages that contain a Deevulga zone.

* **What is loaded:** the ad tag script `t.js` from `https://edge.deevulga.com.br` (or the network address set in Settings > Deevulga).
* **What is sent, and when:** each time a page with a zone is viewed, the visitor's browser requests an ad for that zone and later reports whether the ad was rendered, became viewable or was clicked. These requests include the zone key, the address of the page and the visitor's IP address and browser information, which the network uses to estimate the approximate region and device type, count impressions and detect invalid traffic. No third-party cookies are used. A frequency cap is stored in the browser's localStorage on your own domain, only after consent when the consent option is enabled.
* **Provider:** Deevulga ([deevulga.com.br](https://deevulga.com.br)).
* **Terms for publishers:** [https://deevulga.com.br/termos-publisher](https://deevulga.com.br/termos-publisher)
* **Privacy policy:** [https://deevulga.com.br/privacidade](https://deevulga.com.br/privacidade)
* **Ad policy:** [https://deevulga.com.br/politica-de-anuncios](https://deevulga.com.br/politica-de-anuncios)

== Installation ==

1. In your WordPress admin, go to Plugins > Add New, search for "Deevulga" and click Install, then Activate.
2. In the [Deevulga publisher dashboard](https://app.deevulga.com.br/sites), add your site and copy the verification code.
3. In WordPress, go to Settings > Deevulga, paste the verification code and save. Back in the dashboard, click Verify. The site then goes to review.
4. In the dashboard, create your zones and copy their keys (they start with `z_`). Paste them in Settings > Deevulga and choose after which paragraph the in-post ad appears.
5. Optional: use the shortcode `[deevulga zone="z_..."]` or the "Deevulga: ad zone" widget for other positions.

== Frequently Asked Questions ==

= Do I need a Deevulga account? =

Yes. Create a free publisher account at [deevulga.com.br](https://deevulga.com.br/monetizar-site?utm_source=wordpress.org&utm_medium=plugin&utm_campaign=faq). Your site must be approved before ads are served.

= Can I keep Google AdSense? =

Yes. Paste your AdSense ad unit as the passback of the zone in the Deevulga dashboard. When there is no Deevulga ad, AdSense is shown in the same space. To keep AdSense even if the Deevulga network is unreachable, paste the same ad unit in "Backup ad code" in the plugin settings.

Use a fixed-size AdSense ad unit with the zone's size, keep the AdSense loader script in your theme or AdSense plugin, and turn off AdSense Auto ads (or exclude the zones), so Google does not place ads on top of them. Traffic the network flags as automated gets neither ad, which protects your AdSense account from invalid traffic.

= Will it slow down my site? =

The tag is a small script loaded asynchronously, only on pages that have a zone, and ads are rendered in an isolated Shadow DOM so they do not interfere with your theme's CSS.

= How do I show ads only after consent (LGPD)? =

Enable "Only show ads after the visitor answers the cookie banner" in Settings > Deevulga. Your banner must call `deevulga.consent(true)` on accept and `deevulga.consent(false)` on decline. Consent plugins compatible with IAB TCF v2 work without code.

= Ads do not appear. What should I check? =

Check that your site is approved in the dashboard, that the zone key is correct, and that the page is a single post (automatic placement only runs on posts). New zones can take a few minutes to start serving.

== Screenshots ==

1. Settings page: paste the verification code and your zone keys, and choose where the ads appear.
2. An ad placed automatically inside a post, after the second paragraph.

== Changelog ==

= 0.3.0 =
* Translation-ready, with Brazilian Portuguese included.
* The ad tag is loaded with the WordPress script API.
* Site verification: the plugin can add the dashboard's verification meta tag to the home page.
* Settings link on the Plugins screen, and settings removed when the plugin is deleted.
* Backup ad code (for example, AdSense) shown when the network does not answer in time.

= 0.2.0 =
* Option to show ads only after the visitor's consent (LGPD), compatible with IAB TCF v2.

= 0.1.0 =
* First version.

== Upgrade Notice ==

= 0.3.0 =
Translation-ready, loads the ad tag with the WordPress script API and adds an optional backup ad code.
