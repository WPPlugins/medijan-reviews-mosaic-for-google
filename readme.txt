=== medijan Reviews Mosaic for Google ===
Tags: reviews, ratings, gutenberg, shortcodes, accessibility
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 4.23.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display review counts and ratings manually for free, use your own Google Business Profile API or choose the optional medijan service.

== Description ==

**Use the plugin for free without a subscription.** Enter the average rating and review count yourself and update them whenever you like. All seven templates, the Badge Designer, multiple profiles, the Gutenberg block and shortcodes are free to use.

Use Polylang or WPML String Translation to display a badge in multiple languages with one shared profile and design.

**Only the paid subscription is restricted to business customers.** It is available to businesses, self-employed people acting in a professional capacity, legal entities and special funds governed by public law. Consumers can use the free plugin.

**Optional medijan service for business customers.** For €5 per month per location, including VAT where applicable, the service retrieves the rating and review count daily. Each subscription covers one location on one WordPress installation. Use it in multiple badges and keep other profiles on free manual updates. Checkout shows “Sold through Link” (Stripe Managed Payments).

**Your own Google Business Profile API** is a third option for advanced users. Connect an approved project to retrieve ratings daily without a medijan subscription.

Place a badge in a hero section, footer, contact page or page-builder layout using the Gutenberg block or a shortcode.

**What you can design**

* Choose from seven templates, including Vertical, Horizontal and Minimal. Edit, rename, preview or restore each template independently. Free layout lets you create a badge using your own arrangement.
* Show, hide and reorder the logo, stars, rating, count, source text, date, reviews link and optional Google Maps attribution. Edit the wording and choose which elements link to the reviews. External links open in a new tab, with accessible link wording.
* Configure flex or grid, alignment, gaps, manual line breaks, padding, margin and borders for desktop, tablet and mobile. In horizontal flex layouts, keep individual text elements together when the row wraps.
* Set individual font sizes, line heights, bold, italic and colours. Choose colours from the WordPress and theme palettes or use custom colours. Use a font your site already loads.
* Choose a square, wide or custom image from your local Media Library, text or no logo. Use standard stars, a star character or a supported custom SVG. Fractional ratings fill the stars proportionally.
* Manage multiple named review profiles. Select the profile and template independently in Gutenberg or combine them using a shortcode. Global settings provide defaults for blocks and shortcodes that inherit them.
* Pin the live preview while editing and use sample ratings, dates and attribution to design templates. The sample values stay in the editor.

The badge displays aggregate ratings. It uses local data and assets, and an optional link contacts the destination when a visitor opens it. The plugin uses WordPress language packs when available.

**Google branding and attribution**

Choose the template and visible elements to suit the rules that apply to your use. If you use Google branding, follow Google’s customer reviews guidance for wording, logo placement and dates. The Horizontal and Minimal templates give you starting points for a logo or for stars respectively. Review template settings and wording before publishing, especially if you change visibility or use Free layout. When using artwork you are authorised to use, preserve its proportions, clear space and legibility.

* Google customer ratings and reviews guidance: https://partnermarketinghub.withgoogle.com/brands/google/use-cases/customer-reviews/

For ratings sourced through the medijan service, keep the Google Maps source label visible and legible. Manual ratings can display their own source text.

**Optional daily updates via medijan**

WordPress schedules a refresh once daily with WP-Cron. The medijan service submits at most one rating request per location within 24 hours. A public Google Maps link is enough to identify the location. No Google login or API key is required. If the data provider is still processing the request, WordPress schedules a follow-up check. WordPress displays the latest eligible local snapshot for up to 30 days after retrieval while the saved subscription status permits display. A public as-of date is available only for a successfully retrieved snapshot from a connected subscription with the current service. Sample dates and manually entered ratings are never given a public retrieval date. The subscription status is checked during the server-side update and when you select Check subscription.

== Installation ==

1. Install and activate medijan Reviews Mosaic for Google from Plugins > Add New.
2. Open Settings > medijan Reviews Mosaic for Google. Enter default manual values or add a named profile with its own ratings and link.
3. Insert the medijan Reviews Mosaic for Google block and select your profile. For a shortcode-compatible builder, add `[mjrm_google_reviews]` or `[mjrm_google_reviews id="1"]` with the ID shown in settings.

Your badge is ready. You can edit the values in WordPress at any time for free, without a subscription.

= Optional medijan service (€5 per month per location) =

Under **Basics > Data source**, select **medijan service** and save the profile. Enter its public Google Maps link, check the location and confirm that you are authorised to place a business order. At “Sold through Link” checkout, check your business name, billing address, currency and total. Checkout indicates which tax details are required. Complete checkout only if you want the paid service. Return to WordPress and select **Check subscription** for the first retrieval.

= Own Google Business Profile API (advanced) =

You need a verified location you manage, PHP Sodium and a stable encryption key. Skip these steps for manual entry or the medijan service.

1. In the [Google Cloud console](https://console.cloud.google.com/), choose **Select a project > New project**. Note the project number on the dashboard and [request API access](https://developers.google.com/my-business/content/prereqs).
2. After approval, enable the [APIs listed by Google](https://developers.google.com/my-business/content/basic-setup) in the API Library. The key ones for these steps are Google My Business API, My Business Account Management API and My Business Business Information API.
3. In Google Auth Platform, set up the consent screen and create a **Web application** OAuth client. For the [OAuth Playground](https://developers.google.com/oauthplayground), add `https://developers.google.com/oauthplayground` as an authorised redirect URI. In Playground settings, use your own client ID and client secret. Authorise `https://www.googleapis.com/auth/business.manage` with offline access and exchange the code for tokens. Keep the refresh token private. Google requests management permission. The plugin reads only the average and count. For external apps in testing mode, this token expires after seven days.
4. In the Playground, find your [account](https://developers.google.com/my-business/content/account-data) and [location IDs](https://developers.google.com/my-business/reference/businessinformation/rest/v1/accounts.locations/list). In your WordPress profile, select **Basics > Data source > Own Google Business Profile API (advanced)**. Enter `accounts/ACCOUNT_ID/locations/LOCATION_ID`, client ID, client secret and refresh token. Follow [Google’s policies](https://developers.google.com/my-business/content/policies) on storage and display. Enable automatic retrieval, save and select **Retrieve now**. Check the average and count in the green status box. WordPress schedules daily updates. Manual values serve as a fallback. Only the medijan service provides a public as-of date.
5. To stop direct updates, select manual entry and save. This clears the direct rating snapshot and retains the saved credentials for reuse. Removing a profile deletes its credentials. For profiles with a medijan connection, manage any active subscription and remove the connection before changing sources. Switching sources does not cancel a subscription.

= Optional logos from the Media Library =

1. Open Settings > medijan Reviews Mosaic for Google > Global settings > Logos from the Media Library.
2. Select a locally hosted PNG, JPEG, WebP or SVG image from the Media Library. To upload SVGs into WordPress, use a dedicated SVG plugin that sanitises SVGs on upload and enables them in the Media Library. Review Mosaic displays the media file as an image and preserves its artwork. Link it to the Square logo, Wide logo or Custom logo slot and save. Select the corresponding slot in your badge design.
3. For Google artwork, download from the official [Logos and icons](https://partnermarketinghub.withgoogle.com/brands/google/branding-guidelines/how-to-show-googles-brand/#logos-and-icons) page and review the [customer reviews guidelines](https://partnermarketinghub.withgoogle.com/brands/google/use-cases/customer-reviews/). You are responsible for permission and correct use. The plugin ZIP excludes the original artwork because Google’s download terms do not supply a GPL-compatible redistribution licence.
4. To reduce file size, resize the original canvas proportionally, including its clear space and transparency. Set the image’s alternative text in the Media Library. The badge scales the image proportionally. Existing badges keep their logo slot and display a neutral placeholder until an image is linked. You can also switch to Google as text or No logo.

= How to get the Google Maps link for automatic updates =

1. Open [Google Maps](https://www.google.com/maps/) in your browser.
2. Search for the business location you want to link.
3. Open the location and select **Share**.
4. Select **Copy link**.
5. Paste the link into **Public Google Maps link** in your review profile. Consent to sending the link for the location search and select **Find location**.
6. For automatic updates, confirm the location and your business capacity and complete the optional €5 monthly subscription per location through Link (Stripe Managed Payments). Back in WordPress, select **Check subscription** to retrieve the first rating.

== External services ==

The voluntary donation link and QR code lead to [PayPal](https://www.paypal.com/us/legalhub/paypal/privacy-full). PayPal is contacted only when the link is opened. Donations are independent of both plugin use and the optional subscription.

Both manual entry and daily updates via your own Google Business Profile API connection are free. Neither requires a subscription or a connection to the medijan service.

When you select the medijan service and confirm the location search, WordPress sends the public Google Maps link and a random site identifier to the medijan service hosted on Cloudflare (`review-mosaic-production.theoneandonlymedijan.workers.dev`) to look up the selected company location. The medijan service uses Google Maps services for the initial location lookup. For rating updates, it sends the selected Place ID to DataForSEO and retrieves the public rating and review count. The service sends the latest rating, count and retrieval timestamp to WordPress.

**Sold through Link.** When you start checkout, medijan sends Stripe a connection ID, price reference, quantity and the version of the business declaration you confirmed. Stripe stores the declaration version with the checkout session and subscription. Opening checkout also shares your IP address and browser information with Stripe. You enter contact, billing, payment and applicable tax details directly at checkout. Stripe Managed Payments acts as merchant of record through Link and handles applicable indirect taxes, receipts and order support. medijan checks payment and subscription status to enable access and provides technical support. WordPress receives no card details. The public block and shortcode use local data and assets.

* medijan service: https://review-mosaic.medijan.de/
* medijan general terms (German): https://www.medijan.de/agb/#10a-review-mosaic-optionaler-aktualisierungsdienst-fur-bewertungsdaten
* medijan privacy policy (German): https://www.medijan.de/datenschutzerklaerung/#10a-review-mosaic-wordpress-plugin-und-optionaler-aktualisierungsdienst
* Cloudflare privacy policy: https://www.cloudflare.com/privacypolicy/
* Google privacy policy: https://policies.google.com/privacy
* Stripe privacy policy: https://stripe.com/privacy
* [Link terms including Sold Through Link](https://link.com/terms)
* [Link privacy policy](https://link.com/privacy)
* [Link order and refund support](https://support.link.com/topics/sold-through-link)
* DataForSEO terms: https://dataforseo.com/terms-of-service
* DataForSEO privacy policy: https://dataforseo.com/privacy-policy/

Each profile can use its own direct Google Business Profile connection without a medijan subscription. No account or credentials are required for manual ratings. A daily job contacts Google only for a configured profile whose automatic retrieval is enabled. The plugin sends the OAuth client ID, client secret and refresh token to oauth2.googleapis.com to obtain a short-lived access token. It sends that token and the Google account/location identifier to mybusiness.googleapis.com to request the rating and review count. Google receives the server's request metadata. The plugin does not retrieve review text or reviewer names. It stores the latest successful rating and count locally and stops displaying API data after 48 hours without a successful refresh. Expired database snapshots are removed on the daily cleanup.

Users must already have permission for the API access, local storage and public display they enable. The plugin does not grant Google permissions.

* Google Business Profile API Terms: https://developers.google.com/my-business/content/terms
* Google Business Profile API Policies: https://developers.google.com/my-business/content/policies
* Google Privacy Policy: https://policies.google.com/privacy

== Frequently Asked Questions ==

= How do I switch from an earlier test version? =

Back up your database and leave the option to erase all data turned off. Deactivate the previous version without deleting it. Activate the new plugin on the same site. Keep your WordPress security keys and service address unchanged. The plugin reuses your profiles, templates and connections. Previous shortcodes and blocks remain available on upgraded sites unless another plugin has registered the same names. Use the shortcodes shown in Settings for new badges.

Deactivating version 4.22.3 clears the last ratings retrieved by the subscription service. Check the existing subscription in the profile or wait for the next successful refresh. No new purchase is required.

= Do I need a subscription to display a badge? =

No. Enter the rating and review count manually and publish the badge for free. Adding a profile does not start a subscription. The optional €5 monthly fee applies to each location you subscribe to through medijan. You can also use your own approved Google Business Profile API project without a medijan subscription.

= How do I manage or cancel the optional subscription? =

Subscriptions renew monthly. Open Recurring in [Link](https://app.link.com/), select the subscription and confirm cancellation before the next billing date. Check the confirmed end date. Keep the profile connected to use the service until the paid period ends. Disconnecting a profile or uninstalling the plugin does not cancel the subscription.

Cancelling early alone does not entitle you to a prorated refund. More favourable Link policies and statutory rights still apply. Contact [Link support](https://support.link.com/topics/sold-through-link) for receipts, payments and refund requests. Contact medijan for technical issues with updates.

= How do I use the same template in Gutenberg and in a shortcode? =

In Settings, load a template into the Badge Designer, make your changes, then save them back to its template slot. In Gutenberg, select a profile and a badge template independently. A shortcode can reference the same saved template: `[mjrm_google_reviews id="1" template="vertical"]` or `[mjrm_google_reviews_1 template="vertical"]`. The bundled template IDs are `vertical`, `horizontal`, `minimal`, `horizontal-dark`, `minimal-dark`, `minimal-rose` and `snowflakes`. The built-in names and badge text follow the WordPress site language. Saved names and wording remain available as originals. Polylang and WPML String Translation can supply their translations. The previous IDs remain supported. Renaming a template keeps its ID. All templates are available without a subscription.


= Do I need a Google API key or OAuth account? =

No credentials are required for manual ratings. The optional medijan subscription uses a public Google Maps link and requires no Google account sign-in. The direct Google Business Profile integration uses its own OAuth credentials. It requires PHP Sodium and a stable server-side key. The plugin can use WordPress AUTH_KEY and AUTH_SALT, or a dedicated MJ_REVIEW_MOSAIC_KEY constant. Keep the key backed up separately from your database. Rotating the key requires entering the Google secrets again.

= Can I use the plugin with Elementor, Divi or another page builder? =

Use the builder's Shortcode widget or module, provided it executes WordPress shortcodes.

= How do the responsive settings inherit? =

Desktop applies by default. Tablet overrides it at up to 1024 CSS pixels. Mobile adds its own overrides at up to 767 CSS pixels. Unset values inherit from the larger layout. Content, profile and link settings are shared across devices.

= How do I use one profile across languages? =

Use the same profile and template on translated pages. Edit the original text in the Badge Designer. Translate saved template names and badge text in Languages > Translations in Polylang or WPML > String Translation under Reviews Mosaic for Google. Check the source language in WPML. Polylang uses one translation for identical strings.

Translate individual block text overrides with the page. Keep {rating}, {count} and {date} intact. Missing translations fall back to the saved text. Bundled defaults use WordPress language files. Layout, count, average and data source are shared. Additional languages require no extra subscription.

= Can I add my own translation? =

Use translate.wordpress.org or scan the plugin with Loco Translate. Install PHP MO files for the chosen locale. Gutenberg and the settings preview also use WordPress JavaScript translation JSON files. Preserve custom translations outside the plugin folder so updates do not replace them.

= How do I preview or reset a template? =

Open Templates in the plugin settings. Select a thumbnail to open its template. Use the Desktop, Tablet or Mobile icons to preview it. Assign a template under Appearance in a profile. Changes saved to that template apply to profiles that use it. Select **Edit in Badge Designer** to open an editable draft. Save a draft for later, publish it as the global default, or use Save as template to update a selected template or create your own. The template card displays its shortcode. Reset defaults restores only the selected template’s appearance after confirmation. Its name, your other templates and your review profile data stay as they are.

= How do I transfer a design to another site? =

In Global Settings, open Badge Designer > Save as template > Transfer template settings. Select Export to copy the current responsive design as JSON. Paste it into the same field on the other site and select Import / Save. This saves an editable draft. Use the existing designer actions to save it as a new template or publish it as the global default. Profile data, link destinations and subscriptions are outside the transfer.

= When does the as-of date appear? =

The public date reflects the last successful retrieval for a connected subscription using the current service. It can be hidden in Visibility and order. The preview can show a sample date and Google Maps label even in free mode. These samples are for design only. When the service reports that the subscription no longer allows updates, the plugin clears the subscription snapshot. The public badge does not contact Stripe or Google to verify a subscription during a page view.

= Can I use an anchor or relative link? =

Yes. Turn on Internal link target, then enter an anchor such as `#reviews` or a relative URL. It opens in the current tab. An external HTTPS link opens in a new tab. If you enter screen-reader link text, the plugin announces the new tab for external links.

= What if a change is missing on my site? =

If a page cache or page builder stores rendered HTML, clear the affected page or cached fragment so it renders again. Edits to a saved template apply wherever the template is selected, subject to direct block overrides.

= Do I have to upload a logo? =

You can use text or hide the logo entirely. Empty logo slots show a neutral placeholder. Uploading or changing an image affects all badges using that slot.

= How do I remove all plugin data? =

Deleting the plugin does not cancel a subscription. Check each linked location and cancel any recurring subscription first. To use the remaining paid period, wait until it ends. Then select “Remove connection” for each medijan profile. Pending orders and unverified connections also block cleanup.

Back up your data. Under **Uninstall**, enable **Delete all local plugin data when uninstalling** and save your preference. Adding a new medijan connection resets this preference. Deactivate the plugin, then delete it under **Plugins**. Only deletion removes this site's plugin settings, profiles, local credentials, templates, ratings, scheduled tasks and legacy ratings table. On multisite, each site opts in separately.

Cleanup is off by default. Leave it off when switching versions. Deactivation stops scheduled updates and clears cached medijan ratings. Page content, blocks, shortcodes, Media Library files, backups, wp-config.php entries and records held by third parties remain untouched. You can also revoke Google access in your Google account.

== Screenshots ==

1. Seven templates with shortcodes. Dotted outlines mark empty logo slots.
2. Badge Designer with a pinned preview, spacing and font settings. The example logo comes from the Media Library.
3. A badge in the Gutenberg editor with star symbol and responsive styling controls.
4. A compact review badge alongside the main content of a public page.
5. A horizontal footer badge with a logo linked from the Media Library.
6. Three profile data sources and a successful retrieval via your own Google Business Profile API, showing the time, count and average rating.

== Changelog ==

= 4.23.2 =
* Validate Google OAuth client IDs before saving profiles and preserve special characters in valid credentials.

= 4.23.1 =
* Profile status now explains seven common Google OAuth errors and suggests how to fix them. The plugin does not store the Google error response.

= 4.23.0 =
* New plugin name and shortcode prefix. Upgrades retain previous shortcodes, profiles, templates and service connections. Improved input validation and responsive style loading through WordPress.

= 4.22.3 =

* Add optional data cleanup on uninstall and check for remaining medijan connections.

= 4.22.2 =
* Show the medijan service sync status beside the profile shortcode, even when the profile is collapsed.

= 4.22.1 =
* Require a business declaration for the optional medijan subscription. The free plugin remains available to everyone.

= 4.22.0 =
* Added saved badge text and template name translations for Polylang and WPML String Translation, plus Gutenberg block translation rules.

= 4.21.2 =
* Preview the selected template immediately on each device before saving a profile. Pinning and sample controls are available in the Badge Designer.

= 4.21.1 =
* Shows the last direct Google retrieval status on each profile, with the retrieval time, review count, average and any error.

= 4.21.0 =
* Choose manual entry (default), medijan or your own Google Business Profile API per profile.

= 4.20.13 =
* Updates logo dropdown labels immediately after saving Media Library logo links.

= 4.20.12 =
* Refreshes live previews after saving Media Library logo links without reloading the settings page.

= 4.20.11 =
* Ships seven responsive templates with default names and badge text translated according to the WordPress site language.

= 4.20.10 =
* Pack the template gallery more tightly while preserving badge preview proportions.

= 4.20.9 =
* Syncs the live preview when a device settings panel is opened.

= 4.20.8 =
* Adds device buttons to the live preview and opens the matching settings panel when switching devices.

= 4.20.7 =
* Makes the upper and lower logo adjustments visible and keeps the responsive editor preview aligned with the block.

= 4.20.6 =
* Adds four responsive margin fields for the logo and stars.

= 4.20.5 =
* Groups logo and star controls in the block editor.

= 4.20.4 =
* Makes the upper logo offset move the logo independently of flex or grid alignment.

= 4.20.3 =
* Adds a responsive top margin for the logo in settings and the block editor.

= 4.20.2 =
* Adds a Settings link to the installed plugins list.

= 4.20.1 =
* Displays SVG logos as locally hosted Media Library images and removes the separate upload field.

= 4.20.0 =
* Supports sanitised SVG logo uploads and gives wide badges more room in the template gallery.

= 4.19.1 =
* Restores the selected logo when reopening the Media Library and supports locally stored logo files when attachment URLs are rewritten.
* Lets valid logo changes be saved when another slot has a broken attachment.

= 4.19.0 =
* Adds a template gallery, collapses profile and template panels, and assigns saved templates directly to profiles.
* Keeps manual rating fields available until a subscription is confirmed.

= 4.18.1 =
* Updates the About section to explain logo redistribution and local Media Library setup.

= 4.18.0 =
* Replaces bundled Google artwork with local logo slots, Media Library selection and neutral placeholders.

= 4.17.1 =
* Handles asynchronous rating updates and retrieves pending results without blocking an admin request.

= 4.17.0 =
* Exports and imports editable Badge Designer settings across installations. Imports save a draft.

= 4.16.1 =
* Keeps the saved profile appearance open and streamlines template card actions.

= 4.16.0 =
* Applies templates to profile previews without reloading or discarding unsaved profile fields.

= 4.15.0 =
* Loads bundled and custom templates into profile previews before saving the profile appearance.

= 4.14.2 =
* Explains in Gutenberg when a badge preview uses sample values because its review source has no saved ratings.

= 4.14.1 =
* Allows deleting individual custom templates after confirmation. Bundled templates can only be reset.

= 4.14.0 =
* Separates badge editing, draft saving, publishing and template creation in the global settings.

= 4.13.0 =
* Adds confirmed reset per template, groups template actions and folds preview settings into a disclosure.
* Tightens public date handling and documents setup, styling, templates and service limitations.

= 4.12.0 =
* Ships the Vertical, Horizontal and Minimal templates with responsive defaults. Existing saved templates are preserved.

= 4.11.1 =
* Keeps logos in the normal flow of horizontal badge rows.

= 4.11.0 =
* Keeps individual badge elements together in horizontal layouts and allows pinning the settings preview.

= 4.10.0 =
* Groups badge spacing controls and adds responsive text line height, bold and italic settings.

= 4.9.0 =
* Adds device-specific line breaks and individual badge margin and padding sides.

= 4.8.0 =
* Adds explicit badge line breaks and responsive container margin and padding.

= 4.7.0 =
* Uses the WordPress colour palette with theme colours and adds responsive colour controls per badge element.

= 4.6.0 =
* Connects the three editable templates to blocks and shortcodes and loads templates as drafts for editing.

= 4.5.4 =
* Removes the background and padding from the Google Maps attribution.

= 4.5.3 =
* Shows editable sample dates and Google Maps labels in previews. Public dates require an automatic subscription snapshot.

= 4.5.2 =
* Fixes individual font size form values and lets saved templates be applied to global settings.

= 4.5.1 =
* Makes Google Maps attribution sortable and adds an optional shared text size.

= 4.5.0 =
* Saves three named template drafts with device previews and export, and adds responsive star top margin.

= 4.4.0 =
* Adds editable reviews text, individual font sizes and template reset controls.

= 4.3.2 =
* Uses the PNG artwork for logo clear space and removes the extra white logo background.

= 4.3.1 =
* Allows unrestricted badge styling in Free layout and links to Google’s design guidelines in the editor.

= 4.3.0 =
* Adds badge templates, local PNG logos, responsive badge borders and Places source attribution.

= 4.2.12 =
* Removes inheritance choices from all global settings dropdowns.

= 4.2.11 =
* Supports custom font fallback lists and simplifies global visibility and order.

= 4.2.10 =
* Consolidates global settings, translates block metadata and adds a local custom font family.
* Restores the text logo and makes responsive style selectors safe across separately cached fragments.

= 4.2.9 =

* Connect directly to the production worker by default and keep the checkout return page on medijan.de.

= 4.2.8 =

* Add live previews for profiles, simplify visibility controls, and update settings branding.

= 4.2.7 =

* Stagger five expanding rings on the Add location button.

= 4.2.6 =

* Fix the Add location button animation and respect reduced motion preferences.

= 4.2.5 =

* Respect profile and global display defaults on existing blocks and reorganize the profile setup.

= 4.2.4 =

* Render profile display settings directly in the WordPress admin and apply profile defaults to both blocks and shortcodes.

= 4.2.3 =

* Configure shortcode display globally and per profile using the Gutenberg display controls.
* Keep source text under the existing visibility and text controls.

= 4.2.2 =

* Put review profiles first and show retrieval results with local date, time, count and rating.
* Allow the optional source text to be edited or hidden for connected profiles and display separate Google Maps attribution.
* Use the built-in medijan service address, with an optional test override.

= 4.2.1 =

* Add eligible wallet and direct debit checkout options and prevent duplicate location subscriptions on the same site.

= 4.2.0 =

* Connect public Google Maps locations for optional paid daily updates via the medijan service.

= 4.1.0 =

* Add optional managed Google OAuth for daily review totals and averages.

= 4.0.5 =

* Delete individual profiles and their stored ratings from the settings page.

= 4.0.4 =
* Includes local PNG artwork for the Google G and the Google wordmark.

= 4.0.3 =
* Updates the display name and adds project, support, review and optional donation information in settings.

= 4.0.2 =
* Uses native WordPress editor icons and keeps element ordering controls on one line.

= 4.0.1 =
* Uses the WordPress Options API for new rating snapshots and imports previous records on upgrade.
* Registers the bundled translations for just-in-time loading.

= 4.0.0 =
* Added named profiles with separate manual values, links and optional automatic retrieval.
* Added independent Desktop, Tablet and Mobile design settings and Flex/Grid controls.
* Added English source strings, German translations and a gettext template.
* Kept legacy blocks and shortcodes readable.
