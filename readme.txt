=== Mangatica Creative ===
Tags: manga, comic, ai, writing, story
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Requires Plugins: mangatica-core
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Paid writing extension for Mangatica. It registers itself with the Mangatica Core extension API and adds long-form story planning, continuity tracking, an AI manga artist profile, an idea board, memory search, and script review.

== Description ==

Mangatica Creative is the writing extension of the Mangatica family. It registers itself with the Core extension API (`mangatica_register_extensions`) and provides the following features.

* Registers the features `manga.plan.longform`, `manga.story.continuity`, `manga.creator.persona`, `manga.idea.expand`, and `manga.memory.recall` with Core.
* Long-form planning (EXT-C01): chapters (arcs) with planned or confirmed status, future plans separated from confirmed events, and an order guard that stops generating a later episode until the previous episode is completed.
* Continuity (EXT-C02): foreshadowing with its status (planned, planted, resolved, dropped), character relationships, character growth, and the world setting (rules, locations, notes).
* AI manga artist profile (EXT-C03): pen name, personality, tendencies, and profile, passed to the prompts of the Creative tasks.
* Idea board (EXT-C04): recommends new ideas with AI (`creative.ideas.expand`), compares candidates, and keeps a rejection history. Ideas are saved into the Core ideas table with the source `creative`.
* Memory search and script review (EXT-C05): searches memories, ideas, episodes, and confirmed events by keywords, and evaluates scripts with AI (`creative.script.revise`) to save a score and revision suggestions per episode.
* Verifies the license against the official store before paid steps run and before episodes that use Creative are generated.
* When the license is expired or does not match this product, new paid steps stop and existing data is kept. There is no grace period: an expired license stops immediately.
* Adds a Mangatica Creative screen with six tabs (License, Long-form, Continuity, AI manga artist, Idea board, Memory and script).
* Delivers updates through the standard WordPress plugin update screen using Plugin Update Checker (bundled under `lib/plugin-update-checker/`; no Composer required at runtime) and the public GitHub release repository (`tonkatsutei-com/mangatica-creative`). Update availability does not depend on the license state.

= Requirements =

* WordPress 7.0 or later
* PHP 8.3 or later
* Mangatica-core 0.13.0 or later (active)
* A license key for Creative issued by the official store

= External services and privacy =

The plugin sends the following data to the license verification API (`https://tonkatsutei.com/tools_api/mangatica/license/verify.php`):

* the license key you entered
* your site URL (used for logging; the number of sites is not limited)

The response contains only the product name and the expiry date. No other production data is sent. The license key is stored in the site options of the network and is never written to logs. TLS certificate verification is always enabled.

For update checks, the plugin uses Plugin Update Checker with the public GitHub release repository (`https://github.com/tonkatsutei-com/mangatica-creative`). The plugin asks the GitHub API for the latest commit of the `main` branch and downloads the GitHub-generated ZIP archive when a newer version is available. No license key or site URL is sent to GitHub. TLS certificate verification is always enabled. The development repository (`tonkatsutei-com/mangatica-dev`) is private and is not contacted.

== Installation ==

1. Install and activate Mangatica Core (0.13.0 or later).
2. Upload the `mangatica-creative` folder to `/wp-content/plugins/`.
3. Activate the plugin through the Plugins screen.
4. Open the Mangatica Creative screen and enter your license key.

== Frequently Asked Questions ==

= Does Creative work without Art Studio? =

Yes. Creative depends on Mangatica Core only. Core artwork can be used for serialized episodes one image at a time.

= What happens when the license expires? =

New AI steps and automatic steps for episodes that use Creative stop, while existing data (plans, continuity, ideas, reviews, posts) is kept. The screen remains available for viewing the stored data.

== Changelog ==

= 0.1.0 =
* Initial release: extension registration, license control, long-form planning, continuity, AI manga artist profile, idea board, memory search, script review, and the Mangatica Creative screen.
