=== RoxyAPI: Astrology, Horoscope, Birth Chart, Vedic Kundli ===
Contributors: roxyapi
Tags: astrology, horoscope, tarot, zodiac, numerology
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.36.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Daily horoscope, tarot, birth chart, natal chart, compatibility, kundli, panchang and numerology widgets. A free daily allowance, no account needed.

== Description ==

RoxyAPI is an astrology plugin for WordPress: a daily horoscope widget, tarot readings, a birth chart and natal chart calculator, zodiac sign compatibility, the Chinese zodiac, numerology and life path numbers, a Vedic kundli and panchang, and the moon phase, for any post, page or sidebar.

RoxyAPI adds Astrology, Vedic, Forecast, Human Design, Chinese Astrology and Feng Shui readings to any WordPress post, page or widget, as Gutenberg blocks and shortcodes. Drop one on a page and it renders a real reading, server side, the moment you activate the plugin. No account, no setup, no calculation code to write. Start on the free daily allowance, then add a key from a plan (from $39 a month, every domain) when you go live.

**One API key. 18+ domains. 261+ endpoints.** Most astrology plugins cover one system. RoxyAPI covers the whole stack, so you build the entire experience without stitching services together:

* **Western astrology:** natal and birth charts, daily, weekly, monthly, and yearly horoscopes, synastry with a house overlay, compatibility, transits, and moon phases
* **Vedic astrology:** kundli, KP charts, panchang, Vimshottari dasha, divisional charts, nakshatras, yogas, gochara transits, and the Bhava Bala and Bhav Chalit house readings
* **Forecast:** cross-domain timelines, transit forecasts, solar returns, and significant dates
* **Human Design:** full bodygraph with type, authority, profile, centers, channels, gates, variables, and penta
* **Chinese astrology:** the BaZi Four Pillars chart, Day Master strength, ten year luck pillars, the Chinese zodiac sign with daily readings and compatibility, the 24 solar terms, and the Chinese almanac day (Tong Shu)
* **Feng shui:** the Kua number with Eight Mansions directions, the nine palace Flying Star chart, bagua sectors, and annual afflictions
* **Mesoamerican astrology:** the Tzolkin day sign, the Mayan chart with Haab and Long Count, a Long Count converter, daily and monthly readings, nawal compatibility, and the Aztec tonalpohualli
* **Vastu:** entrance pada, the Vastu Purusha Mandala, plot analysis, Ayadi, room compliance, and griha pravesh dates
* **Numerology:** Life Path, Expression, Soul Urge, and Personality numbers
* **Kabbalah:** gematria with every spelling shown, name and birth profiles, the 72 names, the Tree of Life, and the Hebrew letters
* **Tarot:** single card, three card, Celtic Cross, and custom spreads
* **Plus:** biorhythm, Ayurveda, I Ching, crystals, dream interpretation, and angel numbers

Every chart is calculated by Roxy Ephemeris and verified against NASA JPL Horizons, with readings in your site language. One key, one plan, no per-domain fees.

**Frequently asked, answered up front**

* **Do I need an account to try it?** No. Blocks and shortcodes render readings straight after activation on a free daily allowance.
* **Do I need to know astrology to use it?** No. Every reading arrives calculated and formatted, so you place a block and pick your options.
* **Is the birth chart accurate?** Charts come from Roxy Ephemeris and are verified against NASA JPL Horizons.
* **Can visitors enter their own birth details?** Yes. Leave the attributes off a reading that takes details and it renders a form; the submission is processed server side.
* **Do I have to write shortcodes?** No. RoxyAPI, Create a reading asks a few questions and writes the shortcode for you to paste.
* **Does it work with my theme?** Yes. Charts are SVG and follow your light or dark theme through CSS custom properties.
* **Where does my API key live?** On your server only. It is never sent to the browser.

**Free to start. Add a key when you go live.**

Every reading works the moment you activate the plugin, with no account. A free daily allowance covers casual traffic so you can build and preview complete pages at no cost. When you are ready for production, add a RoxyAPI API key and the daily limit is removed. There is no separate paid plugin and no locked reading types: the same blocks and shortcodes cover every domain whether or not a key is set. A key simply lifts the daily cap, covers production traffic, and keeps all 18+ domains live under one key. Pick a plan at https://roxyapi.com/pricing.

**Sell astrology reports in your WooCommerce shop**

RoxyAPI turns a reading into a product. Tick Sell a report on a WooCommerce product, choose the report and how it arrives, set your price, and the plugin delivers it after payment. WooCommerce and RoxyAPI are all you need: no other plugin, no files to upload.

* Nine reports to sell: natal chart, synastry, kundli, kundli matching, yearly forecast, Human Design, BaZi, numerology and tarot
* Delivered as a PDF download or a page in the browser, under your brand name, logo, colours and typeface
* After payment the buyer sees Get your report on the thank-you page, in the order email and under My Account, enters their birth details and receives the report
* One report for each one bought. A refund or cancellation closes the link
* Works with the classic and block checkout and with WooCommerce High-Performance Order Storage
* Your site keeps only what was sold and a count. Birth details and documents are never stored

**Also built in:**

* Gutenberg blocks and shortcodes for every reading, plus a visitor form mode for interactive inputs like birth details
* Branded reports: a visitor fills in their details and downloads a finished PDF under your name, logo, colours and typeface
* Pythagorean numerology, full 78 card tarot, and a 2,200+ entry dream symbol dictionary
* Interactive SVG charts and cards that follow your light or dark theme automatically
* Readings in English, German, Hindi, Spanish, Turkish, Portuguese, French, and Russian, following the site language or one setting
* Parent Astrology Section wrapper block that sets the zodiac sign for the Horoscope blocks placed inside it
* Server side caching with per endpoint TTL to keep your API quota low
* API key stays server side. Never exposed to the browser.

**About the service this plugin connects to**

This plugin is a thin WordPress interface to RoxyAPI, a third-party paid service operated at https://roxyapi.com. The astrology, tarot, numerology, and other calculations all run on RoxyAPI servers. **A small free daily allowance lets the plugin display readings without an account; a RoxyAPI API key is required for production use and removes the daily limit.** Pricing and plan tiers are listed at https://roxyapi.com/pricing. Terms of Service: https://roxyapi.com/policy/terms. Privacy Policy: https://roxyapi.com/policy/privacy.

The plugin itself is GPLv2 or later and the source is available at https://github.com/RoxyAPI/sdk-wordpress.

== Shortcode examples ==

Every reading is a shortcode, and what you put inside the brackets decides what your visitors see.

**Ask your visitor.** Leave the details out and the reading shows a form. Visitors enter their own birth date, sign, name or year, and their reading appears on the same page.

`[roxy_natal_chart]` asks for a birth date, time and city
`[roxy_calculate_luck_pillars]` asks for a birth date, time, timezone and gender
`[roxy_get_annual_flying_stars]` asks for a year

**Show a set reading.** Put every detail in the shortcode and every visitor sees the same reading, with no form.

`[roxy_calculate_luck_pillars date="1990-06-15" time="14:30" timezone="Asia/Shanghai" gender="male"]`
`[roxy_get_annual_flying_stars year="2026"]`

Add `mode="form"` to keep the form even when details are set, or `mode="static"` so a placement never shows a form.

**Readings that need nothing.** Some readings take no details and show straight away, such as `[roxy_moon_phase]`, `[roxy_get_daily_hexagram]` and `[roxy_cast_celtic_cross]`.

Every shortcode, with the details it takes and a sample to copy, is listed in your dashboard under RoxyAPI, Shortcodes. Rather not type one? Open RoxyAPI, Create a reading, answer a few questions and copy the finished shortcode, or try the same builder online first: https://roxyapi.github.io/sdk-wordpress/

**Hero shortcodes**

`[roxy_horoscope sign="aries"]`
`[roxy_horoscope sign="aries" period="yearly"]`
`[roxy_horoscope sign="aries" period="monthly" date="2026-10-01"]`
`[roxy_natal_chart birth_date="1990-05-15" birth_time="14:30" lat="40.7128" lon="-74.0060" tz="America/New_York"]`
`[roxy_kundli birth_date="1990-05-15" birth_time="14:30" lat="28.6139" lon="77.2090" tz="Asia/Kolkata"]`
`[roxy_panchang date="2026-04-28" lat="28.6139" lon="77.2090" tz="Asia/Kolkata"]`
`[roxy_mangal_dosha birth_date="1990-05-15" birth_time="14:30" lat="28.6139" lon="77.2090" tz="Asia/Kolkata"]`
`[roxy_kp_chart birth_date="1990-05-15" birth_time="14:30" lat="28.6139" lon="77.2090" tz="Asia/Kolkata"]`
`[roxy_moon_phase]`
`[roxy_bodygraph birth_date="1990-05-15" birth_time="14:30" lat="40.7128" lon="-74.0060" tz="America/New_York"]`
`[roxy_tarot_card spread="three" question="What should I focus on this week"]`
`[roxy_tarot_yes_no question="Should I take the new job"]`
`[roxy_numerology name="Ada Lovelace" birth_date="1815-12-10"]`
`[roxy_life_path birth_date="1990-05-15"]`
`[roxy_biorhythm birth_date="1990-05-15" target_date="today"]`
`[roxy_angel_number number="1111"]`
`[roxy_crystals_by_zodiac sign="aries"]`

Four heroes take no attributes: the three two-person compatibility readings render a visitor form for both people, and the forecast timeline renders a visitor form for the birth details and an optional date window:

`[roxy_synastry]`
`[roxy_gun_milan]`
`[roxy_compatibility]`
`[roxy_forecast]`

**Branded reports**

`[roxy_report report="natal"]` shows the report form. Your visitor fills in their details and downloads the finished report as a PDF under your brand. Add `format="html"` to open it as a page instead. Other reports include `kundli`, `synastry`, `yearly-forecast` and `tarot`.

**Long-tail shortcodes**

A matching shortcode exists for every endpoint in the spec. A sample across the domains:

* Western astrology: `[roxy_calculate_aspects date="1990-07-15" time="14:30:00" timezone="UTC"]`, `[roxy_get_weekly_horoscope sign="aries"]` and `[roxy_get_yearly_horoscope sign="aries"]`
* Vedic astrology: `[roxy_get_hora date="2026-02-03" latitude="17.385044" longitude="78.486671" timezone="UTC"]` and `[roxy_calculate_drishti date="2026-02-03" time="12:00:00" latitude="17.385044" longitude="78.486671" timezone="UTC"]`
* Forecast: `[roxy_generate_digest]` (renders a visitor form, no attributes)
* Human Design: `[roxy_generate_bodygraph date="1990-07-15" time="13:00:00" timezone="UTC" latitude="40.7128" longitude="-74.0060"]`, `[roxy_calculate_variables date="1990-07-15" time="13:00:00" timezone="UTC" latitude="40.7128" longitude="-74.0060"]`, plus the two chart `[roxy_calculate_connection]` and `[roxy_calculate_penta]` which render visitor forms and take no attributes
* Chinese astrology: `[roxy_generate_bazi_chart date="1990-06-15" time="14:30:00" timezone="Asia/Shanghai"]`, `[roxy_get_zodiac_animal id="dragon"]` and `[roxy_get_almanac_day date="2026-02-17"]`
* Feng shui: `[roxy_calculate_kua_number date="1985-07-15" gender="male"]` and `[roxy_get_annual_flying_stars year="2026"]`
* Numerology: `[roxy_calculate_expression full_name="Ada Lovelace"]`
* Tarot: `[roxy_cast_celtic_cross question="What should I know about this path"]`
* I Ching: `[roxy_get_daily_hexagram]`
* Crystals: `[roxy_get_crystal id="amethyst"]`
* Dreams: `[roxy_search_dream_symbols q="water"]`
* Location: `[roxy_search_cities q="berlin"]`

Readings follow your WordPress site language automatically. To pick a language yourself, open the RoxyAPI menu, Branding tab, and set the reading language. Some of the long tail shortcodes above also take a lang attribute, for example `[roxy_get_crystal id="amethyst" lang="es"]`, but the headline readings take the site or Branding setting instead.

Want the chart on its own, without the written report? Open the RoxyAPI menu, Display tab, and turn on Written readings. Every reading on the site then shows its chart, tables, and values with the written text left out. To set it for one placement instead of the whole site, add `hide_readings="1"` to that shortcode, for example `[roxy_natal_chart birth_date="1990-05-15" birth_time="14:30" lat="40.7128" lon="-74.0060" tz="America/New_York" hide_readings="1"]`. Passing `hide_readings="0"` keeps the written text on that placement even when the site setting is on.

== Installation ==

1. In your WordPress admin, go to Plugins, Add New, search for "RoxyAPI", and click Install Now.
2. Activate the plugin.
3. Sign up for a RoxyAPI account at https://roxyapi.com and get your API key.
4. Open the RoxyAPI menu in the WordPress admin sidebar and paste your key.
5. Click Save Changes. Use the Test Connection button to verify.
6. Add a block from the inserter or use the matching shortcode.

**Configure the API key via wp-config.php (recommended for production):**

Add this line to your wp-config.php above the "stop editing" comment:

`define('ROXYAPI_KEY', 'your_roxyapi_key_here');`

When the constant is set, the settings field is disabled and the constant takes priority.

For production hosts that inject secrets via environment variables (Pantheon, WP Engine, Kinsta, Bedrock), also define the encryption key and salt:

`define( 'ROXYAPI_ENCRYPTION_KEY', getenv( 'ROXYAPI_ENCRYPTION_KEY' ) );`
`define( 'ROXYAPI_ENCRYPTION_SALT', getenv( 'ROXYAPI_ENCRYPTION_SALT' ) );`

Without these, the plugin falls back to your WordPress LOGGED_IN_KEY and LOGGED_IN_SALT, which is acceptable for most installs.

== Frequently Asked Questions ==

= Do I need a RoxyAPI account? =

Not to get started. A free daily allowance, no account needed, lets you try the plugin right after install. For production use, add an API key from a RoxyAPI plan: one key covers every reading and removes the daily limit. Pick a plan at https://roxyapi.com/pricing.

= What readings can I add to my site? =

One key covers 18 domains. Western astrology: natal chart, daily / weekly / monthly / yearly horoscopes, synastry with a two way house overlay, compatibility, transits, aspect patterns, and moon phases. Vedic astrology: kundli, KP chart, panchang, Vimshottari dasha, divisional charts, nakshatras, doshas (Manglik, Kaal Sarpa, Sade Sati), and classical yogas. Numerology: Life Path, Expression, Soul Urge, Personality, personal year, and compatibility. Tarot: single card, three card, Celtic Cross, and the full 78 card catalog. Human Design: bodygraph, type, authority, profile, centers, channels, and gates. Forecasts: timelines, transit forecasts, solar returns, and significant dates. Chinese astrology: the BaZi Four Pillars chart, Day Master strength, ten year luck pillars, the Chinese zodiac sign with daily readings and compatibility, the 24 solar terms, and the Chinese almanac day (Tong Shu) with its day officer. Feng shui: the Kua number and Eight Mansions directions, the nine palace Flying Star chart for a building or a year, bagua sectors, and annual afflictions. Mesoamerican astrology: the Tzolkin day sign, the Mayan chart, a Long Count converter, daily and monthly readings, nawal compatibility, and the Aztec tonalpohualli. Vastu: entrance pada, the Vastu Purusha Mandala, plot analysis, Ayadi, room compliance, and griha pravesh dates. Kabbalah: gematria, name and birth profiles, the 72 names, the Tree of Life, and the Hebrew letters. Ayurveda: constitution from the birth chart, dinacharya, ritucharya, a daily reading, and the dosha, rasa, and guna catalogues. Plus biorhythm, I Ching hexagrams, crystal reference data, dream symbols, and angel numbers. Every reading is available as a shortcode. More than 180 of them also ship a matching Gutenberg block, each with sidebar controls for its inputs (a date picker for dates, a dropdown for fixed choices, text and number fields for the rest) and a live preview in the editor. The headline readings (horoscope, natal chart, tarot, numerology, biorhythm, angel number) are built the same way, and the horoscope block adds a variation picker. Interactive multi input readings such as two chart compatibility and nested birth forms stay shortcode and visitor form mode, because the block editor cannot collect their nested input. Browse the full list inside WordPress under RoxyAPI, Shortcodes.

= Can I show readings in another language? =

Yes. Readings follow your WordPress site language on their own, so a Spanish site returns Spanish readings with nothing to configure. To run your site in one language and your readings in another, open the RoxyAPI menu, Branding tab, and pick a reading language: English, German, Hindi, Spanish, Turkish, Portuguese, French, or Russian. Readings switch to that language, though a handful of specialized terms stay in English.

= When does the plugin contact the RoxyAPI service? =

The plugin contacts roxyapi.com only when you take a clear action that requires it:

1. You click the Test Connection button on the settings page.
2. A page on your site that contains a RoxyAPI block or shortcode is rendered (cached for a time that depends on the reading, to keep your API quota low). These requests also happen before you add a RoxyAPI plan, on the free daily allowance.
3. A visitor types into the city or symbol search of a reading form, or sends the form.

The plugin never contacts RoxyAPI on plugin activation, on plugin update, on any admin page that does not display a reading, or in the background. Placing a RoxyAPI block or shortcode on a page is the explicit action that authorizes the render-time calls described above.

= What data is sent to RoxyAPI? =

When the plugin contacts roxyapi.com, the request includes:

* The reading parameters you supply via the block or shortcode (zodiac sign, birth date, name, location coordinates, question text).
* Your site URL, so RoxyAPI can attribute requests to your site for support.
* For a branded report, the brand name, logo address and footer you set on the Reports tab (your site title and site logo when you set none), your site address, and the palette and font you set on the Branding tab.
* The plugin name and version, so RoxyAPI can spot compatibility problems with a particular release.
* Your server outbound IP address (incidentally captured by the receiving server, like any HTTP request).

No site visitor data is collected by the plugin when a visitor only views a page; their IP, user agent, and any browser-side data are not sent to RoxyAPI in the passive case. When a visitor submits a form-mode shortcode (their birth date, name, or question), the plugin sends only the fields they typed, after they tick the consent checkbox. A city or symbol search sends the text typed into it to find matches, before the form is sent. See https://roxyapi.com/policy/privacy for what RoxyAPI does with the data once received.

= Can visitors fill in their own birth details? =

Yes. Drop a reading shortcode with no attributes (for example [roxy_natal_chart]) and the plugin renders an accessible form with a city search that fills in coordinates automatically. On submit the plugin validates the input, applies a per-IP rate limit and a consent checkbox, calls the API server side, and renders the result on the same page. The API key never reaches the browser.

= I am behind Cloudflare or a reverse proxy. Does the visitor rate limit still count each visitor? =

Not until you tell the plugin which forwarded header to believe. The only address a WordPress site can verify is the one the connection arrives from, which behind a proxy is the proxy itself, so by default every visitor shares one bucket. Forwarded headers are ignored because anyone can send them, and a limit that resets whenever a header changes is no limit at all.

If your proxy overwrites a header on every request, opt that header in from your theme functions file or a small site plugin:

`add_filter( 'roxyapi_trusted_proxy_headers', function () { return array( 'HTTP_CF_CONNECTING_IP' ); } );`

Register it with `10, 2` instead and the callback also receives the connecting address, so you can trust the header only while the request really is arriving from your own edge. On a custom setup, return the visitor address yourself with the `roxyapi_client_ip` filter instead.

= Can I sell readings or charts to my clients? =

Yes, and you do not need a separate integration. Place any RoxyAPI shortcode or block on a page, then gate that page with a membership or paywall plugin such as Paid Memberships Pro, Restrict Content, or WP-Members, or sell access as a WooCommerce product through a memberships add-on. Members and buyers who reach the page see the reading; everyone else sees your paywall. Because the chart renders exactly where you place the shortcode, you decide what stays free, like a teaser daily horoscope, and what is paid, like a full natal chart, a compatibility score, or a Vedic kundli. RoxyAPI keeps no birth data, so your client list and their details stay entirely yours.

To sell a finished report instead of access to a page, see the WooCommerce answer below.

= Can I sell astrology reports with WooCommerce? =

Yes. Install WooCommerce, add a simple product, open its RoxyAPI report tab, tick Sell a report, then pick the report (natal chart, synastry, kundli, kundli matching, yearly forecast, Human Design, BaZi, numerology or tarot) and the delivery (PDF download or a page in the browser). Tick Virtual too, since nothing ships. Once a buyer pays, their thank-you page, order email and account show Get your report. They enter their birth details and receive the report under your name, one for each they bought. A refund or cancellation closes the link. A buyer who paid at checkout keeps the report they bought even if you later edit or delete the product. Your site keeps neither their details nor the document.

= Can visitors download a branded report? =

Yes. Place `[roxy_report report="natal"]` or the Branded report block on a page. Your visitor fills in their details and downloads a finished PDF with your brand name, logo and footer, set once under RoxyAPI, Reports, in the palette and font of your readings. Until you set them, a report carries your site title, site logo and site address. To sell it, tick Sell a report on a WooCommerce product. The report is built when the visitor asks for it, and your site keeps neither their details nor the document.

= Is the API key safe? =

Yes. The plugin makes API calls server side in PHP. The key is never sent to the browser. You can also store the key in wp-config.php with define('ROXYAPI_KEY', '...') if you do not want it in the database. Stored keys are encrypted at rest via AES-256-CTR.

= Does this work with caching plugins? =

Yes. The plugin uses WordPress transients, which automatically use Redis or Memcached if you have a persistent object cache.

= Can I customize the styling? =

Yes. The RoxyAPI menu under Branding gives you ready-made palettes, each with its own font, plus a font picker and the colors you can set yourself: accent, labels, page background, card background, text, secondary text, borders and warnings. Custom colors keep your theme font unless you pick one. Each color takes a light value and a dark value, so a dark brand color stays readable for a visitor in dark mode. Charts follow your light or dark mode automatically and read the --roxy-* CSS custom properties, so you can also override any token in your theme stylesheet. Every output element has a .roxyapi-* class you can target.

= Can I hide part of a reading, such as the chart patterns? =

Yes, at two levels. The RoxyAPI menu under Display has Written readings, which removes the interpretation from every reading and leaves the charts, tables and values in place. Below it, Hide sections takes a comma-separated list of section names and removes those blocks outright, so entering `patterns` removes the chart patterns block wherever it appears on your site.

Click the Hide sections field to see every name your version supports, and separate several with commas. The names are internal and stay the same whatever language your site runs in, so the title printed above a block is not one of them. If you enter a name that matches nothing, saving tells you which one, rather than leaving you with a setting that appears to have saved and quietly does nothing.

Those two are separate on purpose. A chart pattern such as a T-square reports the figure, its element and modality, how tight it is and which planets form it. Those are measurements rather than prose, so turning off written readings leaves them in place.

Both can be overridden on a single placement, so one page does not have to follow the whole site. Add `hide_sections="patterns"` to a shortcode and only that reading loses the block, or `hide_sections="none"` to keep a block on one page that the site setting hides everywhere else. `hide_readings="1"` and `hide_readings="0"` work the same way. A block placed in the editor follows the site setting.

You can also target any section yourself from Appearance, Customize, Additional CSS, or from your child theme stylesheet. Every block of a reading is exposed as a CSS part:

`roxy-natal-chart::part(patterns) { display: none }`

`roxy-ephemeris-table::part(changes) { display: none }`

Common section names are readings, patterns, aspects, changes, chart, legend, table and details. A name means the same block everywhere it appears, so one rule covers every reading that has that block: `::part(aspects)` reaches the aspect grid on a natal chart and the aspect list on an aspects table alike. Open your browser inspector and read the part attribute off any block to find the name for it. The same selector restyles a section instead of hiding it, so you can give one block its own background or spacing without touching the rest.

= Which calculation engine powers RoxyAPI? =

RoxyAPI cross-checks its astronomy calculations against the NASA JPL Horizons ephemeris (a public NASA dataset; no affiliation with NASA or JPL). See https://roxyapi.com/methodology for the full breakdown.

= How do I share the zodiac sign across several horoscopes on one page? =

Add the Astrology Section wrapper block, set the sign in its Inspector, then drop Horoscope blocks inside. Each one picks the sign up from the wrapper, so you set it once. Other readings take their inputs from their own sidebar controls.

= Can I try it for free before subscribing? =

Yes. The plugin works the moment you activate it. Add a shortcode or block and it renders on a free daily allowance, no account needed. When you need more headroom, add a key from your RoxyAPI account; see https://roxyapi.com/pricing for current plans. You can also call every endpoint live in your browser at https://roxyapi.com/api-reference, no signup needed.

= Does this work with Elementor, Divi, or other page builders? =

Yes. All RoxyAPI shortcodes work inside any page builder that supports WordPress shortcodes. Use the shortcode in a text or HTML module. The Gutenberg blocks work in the default WordPress editor.

== Screenshots ==

1. Western natal chart wheel with planets, houses, aspect lines, and the chart angles. Rendered server-side, so your API key never reaches the browser.
2. The Shortcodes Library. Every reading across every domain in one searchable, copy-paste browser.
3. Vedic kundli rendered as an interactive chart in North, South, and East Indian styles.
4. Detailed panchang: tithi, nakshatra, yoga, karana, planetary hours, and the auspicious muhurtas for any date and place.
5. Human Design bodygraph with type, strategy, authority, profile, the nine centers, channels, and gates.
6. Astrocartography map. Every planetary line plotted across the world for relocation and travel planning.
7. Daily horoscope card for any zodiac sign, with love, career, health, finance, and lucky details.
8. Connect in seconds. Free to start, with copy-paste shortcodes and a guided quick start.

== Changelog ==

= 1.36.2 =
* Fixed: readings load when WordPress runs in the browser, as in WordPress Playground.

= 1.36.1 =
* Fixed: with two forms on one page, or the same form placed twice, each label and city search works inside its own form.

= 1.36.0 =
* Improved: pages load fewer files and use less memory.
* Fixed: colours, spacing and alignment set on a block in the editor now show on the page.
* Fixed: a form on a page whose address holds accented or non-Latin letters sends visitors back to that same page.
* Fixed: a theme copy of the horoscope form in your-theme/roxyapi/ is used, child theme first.

= 1.35.1 =
* Fixed: today, tomorrow and yesterday follow your site clock, so a horoscope no longer shows the previous day on sites west of UTC.
* Fixed: a birth date not written as YYYY-MM-DD asks for the date again instead of reading today.
* Fixed: the suggested privacy policy text states how long readings are kept and that a city search sends what a visitor types.
* Fixed: a WooCommerce buyer who clicks twice still gets their report.
* Improved: safer structured data, when you turn it on.

= 1.35.0 =
* New: sell a branded report in your WooCommerce shop, with no other plugin. Tick Sell a report on a product, and once a buyer pays they enter their birth details and download the report under your name, one for each they bought.
* New: crystal pairings and cities by country offer a form to your visitors.
* Improved: an Astrology Section added in the editor brings a Horoscope with it, and every horoscope inside it reads the section sign.
* Improved: tarot forms no longer ask visitors for a seed, and an error shown to site admins links to what it means.

= 1.34.1 =
* Improved: tarot readings, the daily card message and every card meaning keep their paragraphs, and every reading shows in full.

= 1.34.0 =
* New: the detailed panchang closes on a reading of the day, and Vedic transits (gochara) carry a written reading in your site language.
* Improved: the kundli birth chart reading sits right under the chart, ahead of the planet table.
* Improved: hide readings also hides the description of each panchang limb.

= 1.33.0 =
* New: synastry opens on a written reading of the relationship, the current dasha leads with a reading of the periods in effect, and the moon phase card carries the reading of the day with the Moon degree.
* Improved: on a translated site, tarot card art, the dasha card, and the signs and planet dignities on horoscopes, the planets table and the moon card read in the site language.
* Improved: Vedic and KP readings show each planet degree within its sign, divisional charts show the degree in that chart, and KP and Vedic tables name the ayanamsa they use.
* Fixed: forecast highlights keep their spacing, so each strength bar sits beside its own date.

= 1.32.1 =
* Improved: tested against WordPress 7.2 and PHP 8.6.
* Fixed: a deprecation notice on PHP 8.6.

= 1.32.0 =
* New: transits open on a written reading of the whole sky for your visitor's chart, then read every aspect with the dates it is in effect and each exact pass.
* Improved: forecast events read as written entries, and transit rows show planets and aspects in your visitor's language.

= 1.31.0 =
* New: the Human Design bodygraph opens its reading with a written overview of the whole chart, and the incarnation cross and hexagram names appear in your visitor's language.

= 1.30.0 =
* New: visitors look up any dream symbol by name. Place [roxy_get_dream_symbol] or [roxy_search_dream_symbols] with nothing inside the brackets, or the matching block, and visitors type a word, pick the symbol and read its meaning.

= 1.29.0 =
* New: the kundli reads the whole birth chart for your visitor: how the Lagna and the Moon meet, where the Lagna lord sits, and the yoga or placement that sets the chart apart, beside a table of every planet.
* Improved: every planet reads in its rashi and nakshatra, and each of the twelve houses reads from its lord and the planets inside it, written for that chart.

= 1.28.0 =
* New: the natal chart reads the whole chart for your visitor, with an opening, love, career and home, and a closing, plus readings for the Ascendant and Midheaven.
* Improved: horoscopes show the sky behind each reading: where the planets stand, the Moon phase, eclipses and retrogrades, and a crystal of the day that opens its own card.
* Improved: a tarot spread reads as a finished result, each card with its own reading, and every tarot card shows at its printed proportion.

= 1.27.0 =
* New: a report carries your site title, site logo and site address until you set your own brand on the Reports tab.
* Improved: Pluto draws in the orb form astrologers use, on every chart.
* Fixed: charts keep their own letter spacing and focus outline on any theme, so labels such as the Vastu mandala names stay readable.
* Improved: cleaner text for every reading without a chart.

Older entries are in changelog.txt: https://github.com/RoxyAPI/sdk-wordpress/blob/main/changelog.txt

== Upgrade Notice ==

= 1.36.2 =
Readings load in WordPress Playground, the in-browser WordPress.

= 1.36.1 =
Forms placed together on one page each keep their own labels and city search.

= 1.36.0 =
Pages load fewer files and use less memory, and block styles set in the editor now show.

= 1.35.1 =
Horoscopes follow your site day, and the suggested privacy text matches what the plugin does.

= 1.35.0 =
Sell a branded report in your WooCommerce shop: the buyer pays, enters their birth details and downloads it.

= 1.34.1 =
Tarot readings in full, with their paragraphs.

= 1.34.0 =
Written readings on the panchang and Vedic transits, and the kundli reading right under the chart.

= 1.33.0 =
Written readings on synastry, the current dasha and the moon phase, tarot art and Vedic cards in your site language, and planet degrees in every Vedic chart.

= 1.32.1 =
Tested against WordPress 7.2 and PHP 8.6.

= 1.32.0 =
A written reading of the whole sky on transits, with dated aspects.

= 1.31.0 =
A written reading of the whole Human Design bodygraph, with cross and hexagram names in your visitor's language.

= 1.30.0 =
Visitors look up any dream symbol by typing its name.

= 1.29.0 =
A written reading of the whole kundli, with every planet and every house read for the chart.

= 1.28.0 =
A written reading of the whole natal chart, horoscopes that show the sky behind each reading, and tarot spreads that read card by card.

= 1.27.0 =
Reports carry your site name and logo from the start, Pluto in its astrological orb form, and cleaner readings without a chart.
