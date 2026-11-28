=== AI Internal Linking Manager ===
Contributors: kumarharshit
Donate link: https://kumarharshit.in/
Tags: internal linking, automatic internal links, seo internal links, keyword linking, internal link builder
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

HTML-safe automatic internal linking for WordPress with Unicode support, link density controls, bulk CSV import/export, and 30-day trash recovery.

== Description ==

**AI Internal Linking Manager** helps you automate internal linking across your WordPress posts, pages, and custom post types without breaking HTML, images, code blocks, or formatting.

### Key Features

* **HTML-Safe Automatic Linking** - Uses an HTML-aware tokenizer so links are only placed in plain text nodes, never inside existing `<a>` tags, `<img>` attributes, `<code>`, `<pre>`, `<script>`, `<style>`, or shortcodes.
* **Unicode & Multilingual Matching** - Full UTF-8 support for Hindi, Arabic, European, and symbol-containing keywords (such as `C++`), with accurate multilingual word counts.
* **Longest-First Phrase Priority** - Longer keyword phrases are matched before shorter sub-words, and original text casing in your posts is always preserved.
* **Self-Link & Duplicate Protection** - Automatically prevents a post from linking to its own URL and avoids adding duplicate links for the same keyword or target URL on a page.
* **Granular SEO Controls** - Configure links per 100 words, maximum links per post, allowed public post types, heading rules (H2–H6), case-sensitive matching, `target="_blank"`, and `rel="nofollow"`.
* **Per-Post Exclusion** - Exclude individual posts or pages directly from the post editor meta box.
* **Server-Friendly Background Queue** - Deduplicated, locked batch processing via WP-Cron and manual batch runner so your site stays fast.
* **Inline Keyword Editing & 30-Day Trash** - Edit keywords/URLs anytime or move them to Trash (automatically unwrapping only that keyword's links while preserving all formatting and other links). Expired trash items are cleaned automatically via daily WP-Cron.
* **CSV & JSON Import/Export** - Import/export keywords via UTF-8 CSV (Excel-compatible with formula injection protection) and back up or migrate settings via JSON.
* **Opt-In Uninstall Cleanup** - Keeps your keywords and links safe during reinstalls unless you explicitly enable "Delete all plugin data on uninstall" in Settings.

== Installation ==

1. Go to **Plugins > Add New** in your WordPress dashboard.
2. Search for **AI Internal Linking Manager**, click **Install Now**, and **Activate**.
3. Open **AI Internal Linking** in the left admin menu.
4. Add your keyword-URL pairs, adjust your **Settings**, and click **Scan & Process All Posts Now**.

== Frequently Asked Questions ==

= Will this plugin break my images, headings, or code blocks? =

No. The linking engine parses HTML comments, tags, shortcodes, and text nodes separately, so it never inserts links inside HTML attributes, existing links, `<code>`, `<pre>`, `<script>`, `<style>`, or disallowed headings.

= Does it support Hindi and other non-English languages? =

Yes. Keyword matching and word counting use full UTF-8 Unicode patterns so non-Latin scripts work accurately.

= Can I exclude specific posts or landing pages from automatic linking? =

Yes. Every allowed post type includes an **AI Internal Linking** meta box in the editor where you can check "Exclude this post from automatic internal linking".

= What happens when I delete a keyword? =

Moving a keyword to Trash cleanly unwraps only that specific keyword's links from your posts without touching other links or post formatting. The keyword remains recoverable in Trash for 30 days before automatic daily cleanup.

= Will deleting the plugin erase my keywords and links? =

By default, **No**. Your data is preserved for safety unless you explicitly enable "Delete all plugin data & unwrap links when plugin is deleted" in the plugin Settings.

== Screenshots ==

1. Main Dashboard with keyword management, inline editing, and batch processing.
2. Settings page with link density, post types, heading rules, and SEO link attributes.
3. Reports & Analytics dashboard with top keywords and queue monitoring.
4. CSV Keyword Import/Export and JSON Settings backup.
5. 30-day Trash & recovery system.

== Changelog ==

= 8.0 =
* Rebuilt linking engine with HTML-safe tokenizer (prevents breaking HTML attributes, images, code blocks, shortcodes, and nested links).
* Added full UTF-8 Unicode support for Hindi and non-English keyword matching and word counting.
* Added longest-first keyword priority and automatic self-linking prevention.
* Switched content updates to safe direct database writes to preserve `post_modified` dates, prevent `wp_slash`/cron `kses` corruption, and stop `save_post` loops.
* Fixed keyword link removal so deleting one keyword never strips attributes from other keywords or collapses post whitespace/formatting.
* Redesigned processing queue with IDs-only chunked bulk inserts, deduplication, batch locking, and automatic cleanup of old completed rows.
* Added inline Edit Keyword modal, per-post Exclude meta box, and SEO controls (`max_links_per_page`, `case_sensitive`, `target="_blank"`, `rel="nofollow"`).
* Fixed settings checkbox saving bug, duplicate JS handlers, XSS in usage report tab, search pagination count, and missing admin CSS styles.
* Implemented working Reset to Defaults, Settings JSON Export/Import, daily automated Trash cleanup, and safe plugin-only cache/queue cleanup.
* Made uninstall data removal opt-in (default OFF) and fixed the uninstall `OFFSET` pagination bug and multisite support.
* Confirmed compatibility with WordPress 7.2 and PHP 8.6.

= 1.0.0 - 2024-01-15 =
* Initial release of AI Internal Linking Manager.

== Upgrade Notice ==

= 8.0 =
Major reliability, security, and WordPress 7.2 / PHP 8.6 upgrade featuring an HTML-safe Unicode linking engine, inline keyword editing, per-post exclusions, and full Plugin Check compliance.