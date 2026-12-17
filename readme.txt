=== Prompterless ===
Contributors: khircom
Tags: chatbot, ai chat, chat widget, customer support, lead generation
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 3.2.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an AI-powered chat widget to your WordPress site and sync your website content so the AI can answer visitor questions accurately.

== Description ==

**Prompterless** connects your WordPress site to the [Prompterless](https://prompterless.com) AI platform, letting you add a smart chat widget that answers your visitors' questions around the clock.

= Smart Chat Widget =

Deploy an AI-powered chat widget on your website that:

* **Answers visitor questions** — using your site's own content as context
* **Runs 24/7** — no live agents needed
* **Speaks your visitors' language** — the widget answers in English, French, Arabic, Spanish and nine more languages
* **Admin in your language** — the settings page is translated into French, Arabic and Spanish
* **Works with every theme** — a single lightweight script tag, no frontend framework required
* **Keeps answers short** — choose short, normal or detailed answers
* **Collects leads** — optionally asks visitors for their email (and phone) after a few answers, and emails you each new lead
* **Learns from feedback** — visitors can mark answers as helpful or not helpful
* **Fits your site** — light, dark or automatic theme, your brand colour, left or right position

= Website Knowledge Sync =

Sync your website content directly from the WordPress admin so the AI chat widget can give accurate, site-specific answers. Data is stored securely and linked to your widget.

= Two Easy Setup Paths =

1. **Connect Your Account** (Recommended) — Sign in, select a pre-configured widget, and activate it with one click.
2. **Quick Setup with Widget ID** — Paste your Widget ID from the Prompterless dashboard for instant activation.

= Key Features =

* Two integration paths for flexibility
* Activate/deactivate the widget without deactivating the plugin
* Change the widget's theme, colour, answer length, feedback buttons and lead form from the WordPress admin
* Warns you when the widget is limited to other domains and lets you allow your site in one click
* Choose the widget language when you connect your account
* Website content sync: your AI assistant learns your site's content for accurate answers
* Full admin settings page with clear instructions
* Configuration verification on page load to detect stale or deleted embeds
* Clean uninstall — removes all plugin data when deleted

= Third-Party Service =

This plugin connects to the [Prompterless](https://prompterless.com) platform to power the AI chat functionality. Data is sent to `https://prompterless.com` when you:

* Sign in or verify your account from the plugin settings page
* Fetch or manage your embed configurations
* Sync your website content for AI training
* Read or change your widget's settings (theme, answer length, feedback buttons, lead form)
* Load the chat widget script on the frontend for your visitors

Please review the Prompterless [Terms of Service](https://prompterless.com/terms) and [Privacy Policy](https://prompterless.com/privacy) before use.

== Installation ==

= Automatic Installation =

1. In your WordPress admin, go to **Plugins → Add New**.
2. Search for **Prompterless**.
3. Click **Install Now**, then **Activate**.
4. Go to **Settings → Prompterless** to configure.

= Manual Installation =

1. Download the plugin ZIP file.
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP file and click **Install Now**.
4. Activate the plugin.
5. Go to **Settings → Prompterless** to configure.

= Connect Your Account (Recommended) =

1. After activation, go to **Settings → Prompterless**.
2. Click **Connect Your Account** and sign in with your Prompterless account.
3. Select a widget from the list and click **Integrate**.
4. Done! Your AI chat widget is live on your site.

= Quick Setup with Widget ID =

1. Go to **Settings → Prompterless**.
2. Click **Quick Setup with Widget ID**.
3. Enter your **Widget ID** (from the Prompterless dashboard under Embeds).
4. Select a language and click **Save**, then **Integrate**.

= Minimum Requirements =

* WordPress 5.8 or greater
* PHP 7.4 or greater

== Frequently Asked Questions ==

= Do I need a Prompterless account? =

Yes. You need an account to get a Widget ID or use the account connection setup. You can create a free account at [prompterless.com](https://prompterless.com).

= Is the plugin free? =

The plugin itself is completely free. Prompterless offers a free plan with a generous message allowance. Paid plans are available for higher usage and additional features.

= Will this slow down my website? =

No. The plugin injects a single `<script>` tag with the `defer` attribute, so it loads asynchronously and does not block page rendering or affect your Core Web Vitals.

= Can I use it on multiple sites? =

Yes. Create a separate embed (widget) for each site in your Prompterless dashboard, or use the same widget across multiple sites.

= How do I deactivate the chat widget without deactivating the plugin? =

Go to **Settings → Prompterless** and click the **Deactivate** button in the green status banner.

= What data is sent to Prompterless? =

* **Authentication**: Email and password are sent only when you sign in from the settings page.
* **Website sync**: When you click "Sync Website Content," your public pages are sent for AI training.
* **Widget settings**: When you open or save the widget settings, the settings and your site address are sent to Prompterless.
* **Frontend widget**: The chat widget script is loaded from `prompterless.com` for your visitors. Messages visitors type, answer ratings and, if you turn on the lead form, the name, email and phone number visitors choose to enter are processed and stored by Prompterless. The plugin itself stores no visitor data in WordPress. See the Prompterless Privacy Policy for details, and mention the chat widget in your own privacy policy.

= Can the widget collect leads? =

Yes. Turn on the lead form under **Settings → Prompterless → Widget settings**. After the number of answers you choose, the widget asks the visitor for their email (and optionally phone number). Leads appear in your Prompterless dashboard, and you can have each new lead emailed to you. The form is off by default.

= The widget doesn't answer on my site. What do I check? =

If your widget is limited to certain domains in your Prompterless dashboard, the settings page shows a warning with an **Allow this site** button. Click it to add your site's domain.

= Can I customize the AI assistant's behavior? =

Yes. In your Prompterless dashboard, you can configure the assistant's persona, train it on specific content, set response guidelines, and more. The WordPress plugin connects to whatever configuration you've set up.

= Does the plugin modify my database? =

The plugin stores its settings in the standard WordPress `wp_options` table. No custom database tables are created. All options are removed when you uninstall (delete) the plugin.

= Is the plugin compatible with caching plugins? =

Yes. The chat widget loads asynchronously and works with all major caching plugins (WP Rocket, W3 Total Cache, LiteSpeed Cache, etc.).

= How do I reset the plugin? =

Go to **Settings → Prompterless**, scroll to the bottom, and click **Reset Plugin**. This disconnects your account and clears all configurations.

== Screenshots ==

1. Chat widget configuration — set up your AI chat widget directly from the WordPress admin.
2. Live chat in action — see how visitors interact with your AI-powered chat widget on the frontend.

== Changelog ==

= 3.2.0 =
* New: French, Arabic and Spanish translations of the settings page.
* The subscription and sync status lines on the settings page are now translatable too.

= 3.1.0 =
* New: change the widget's theme (light, dark, automatic), colour, position, title, welcome message, answer length, feedback buttons and lead form from the WordPress admin.
* New: warning and one-click fix when the widget is limited to other domains.
* New: choose the widget language when you connect your account.
* Fix: Website Knowledge Sync and the configuration check now work for widgets picked from your account, not only for a Widget ID typed in.
* Fix: the plugin only loads widget scripts from the Prompterless server.
* Uses the WordPress 6.3+ script loading strategy for the deferred widget script.
* Tested with WordPress 7.2.

= 3.0.0 =
* Streamlined plugin to focus on embed chat widget and website content sync.
* Removed AI Content Studio and dashboard widget features.
* Removed MCP integration and external plugin downloads.
* Simplified admin settings page.
* Security hardened — nonce verification, capability checks, and input sanitization on all endpoints.
* Clean, lightweight codebase.

= 2.0.0 =
* Complete redesign of the admin settings page with a modern, card-based UI.
* Added two integration paths: one-click automatic setup and manual Widget ID entry.
* Added Website Knowledge Sync for training the AI on your site content.
* Security hardened — nonce verification, capability checks, and input sanitization on all endpoints.
* Added configuration verification on page load to detect stale or deleted embeds.
* Improved uninstall handler to clean up all plugin data.
* Added plugin reset option for starting fresh.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 3.2.0 =
The settings page is now available in French, Arabic and Spanish.

= 3.1.0 =
Edit the widget's theme, answer length, feedback buttons and lead form from WordPress, and website sync now works for widgets picked from your account.
