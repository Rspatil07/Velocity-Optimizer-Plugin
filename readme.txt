=== Velocity Optimizer ===
Contributors: rohitpatil07, alkesh7
Author URI: https://rohitpatil.rf.gd
Tags: database, cleanup, cache, performance, optimization
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Clean WordPress database clutter, analyse database health, schedule maintenance, and purge supported caches from one lightweight dashboard.

== Description ==

Velocity Optimizer is a lightweight, security-conscious database and cache maintenance plugin. It gives you a clear, single-screen view of database clutter and cache status, then lets you clean it up safely with one click, on a schedule, or from WP-CLI.

**What it does**

* Scores overall database health and highlights exactly what is safe to clean.
* Removes post revisions, auto-drafts, trashed posts, spam and trashed comments, trackbacks, pingbacks, orphaned post meta, and expired or all transients.
* Reclaims free table space with a native database table optimisation pass.
* Detects and purges eleven popular cache layers (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, FlyingPress, Breeze, SiteGround Optimizer, NitroPack, Autoptimize, Hummingbird, WP-Optimize) plus any persistent object cache, through each plugin's own public purge API.
* Adds a one-click "Purge Entire Cache" button to the WordPress admin toolbar.
* Runs unattended maintenance through WP-Cron on a daily, weekly, or monthly schedule, with an optional email summary after every run.
* Keeps a searchable, exportable (CSV/JSON) audit trail of every cleanup and purge, with configurable retention.
* Ships full WP-CLI support (`wp velocity-optimizer status|clean|purge-cache|logs`) for server automation.
* Supports Multisite: activation, scheduled maintenance, and uninstall all run per-site.

**Built with security in mind**

* Every action requires a valid WordPress nonce and the `manage_options` capability (filterable via `velocity_optimizer_capability`).
* All SQL uses `$wpdb->prepare()` placeholders for values; the handful of dynamic table/column identifiers required for bulk cleanup are always checked against a hardcoded allow-list, never taken from user input.
* All output is escaped, all input is sanitised, and CSV exports neutralise formula-leading characters to prevent spreadsheet injection.
* Nothing phones home. No telemetry, no remote requests, no third-party services.

= Supported cache plugins =

* LiteSpeed Cache
* WP Rocket
* W3 Total Cache
* WP Super Cache
* FlyingPress
* Breeze
* SiteGround Optimizer
* NitroPack
* Autoptimize
* Hummingbird
* WP-Optimize
* Any persistent object cache (Redis, Memcached, etc.)

== Installation ==

1. Upload the `velocity-optimizer` folder to `/wp-content/plugins/`, or install the plugin through the WordPress plugin screen directly.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. Open **Velocity Optimizer** from the admin menu to review your database health snapshot.
4. Visit **Velocity Optimizer > Settings & History** to enable modules, configure scheduled maintenance, and review cleanup history.
5. Create a full site backup before running your first cleanup; some operations are irreversible.

== Frequently Asked Questions ==

= Is it safe to run on a production site? =

Yes, with normal precautions. Every module is opt-in and clearly labelled. Two modules that touch active, in-use data (deleting all transients, optimising tables) are marked "aggressive" and excluded from scheduled runs by default. Always keep a current backup, as with any destructive database operation.

= Will it work with my cache plugin? =

Velocity Optimizer detects a supported cache layer automatically and only calls that plugin's own public purge function. If your cache plugin is not yet supported, use the `velocity_optimizer_cache_adapters` filter to register a custom adapter; see the plugin's developer documentation on GitHub.

= Does it support Multisite? =

Yes. Activation, scheduled maintenance, and the uninstall routine all run per-site, including on subsites created after network activation.

= Does it support WP-CLI? =

Yes. Run `wp velocity-optimizer status`, `wp velocity-optimizer clean <module|all>`, `wp velocity-optimizer purge-cache`, or `wp velocity-optimizer logs` from the command line.

= What happens to my data when I uninstall the plugin? =

By default, settings and history are kept in case you reinstall. Enable "Delete plugin data on uninstall" in Settings if you want Velocity Optimizer to remove its options and history table when it is deleted.

== Screenshots ==

1. Optimisation dashboard with health score, cleanup candidates, and one-click actions.
2. Settings screen with modules, automation, and interface options.
3. Cleanup history and system information screens.

== Changelog ==

= 1.0.1 =
* Hardened PHPCS/WordPress Coding Standards compliance across the codebase (documented, justified exceptions only where direct SQL is required).
* Added translator comments for all remaining translatable strings with placeholders.
* Verified compatibility with WordPress 7.0 and PHP 7.4–8.3.
* Added a project readme.txt for WordPress.org-style distribution and Plugin Check compliance.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Maintenance release: coding-standards, documentation, and compatibility-verification update. No settings or database changes; safe to update.
