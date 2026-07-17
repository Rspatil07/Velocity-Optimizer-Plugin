# Velocity Optimizer installation

1. Back up the complete WordPress database and confirm that the backup can be restored.
2. Test the ZIP on a staging copy that uses the same WordPress, PHP, database, and cache stack as production.
3. In WordPress, open **Plugins → Add New → Upload Plugin**.
4. Select `velocity-optimizer.zip`, install it, and activate it.
5. Open **Velocity Optimizer → Settings & History**. Review enabled modules, the backup confirmation, cache behaviour, and schedule.
6. Open the dashboard and run a small safe module such as **Expired Transients** first.
7. Confirm the history row and site behaviour before using **Clean Everything**.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- MySQL 5.7+/MariaDB 10.3+ recommended
- `manage_options` capability for administration (filterable)
- A working WP-Cron runner for automatic cleanup

## Multisite

The plugin can be activated per site or network-wide. Network activation creates the current schema for existing sites in batches of 100. A `wp_initialize_site` handler provisions sites created later. Each site has separate settings, snapshots, locks, schedules, and a log table using that site's table prefix.

## Production checklist

- Use a maintenance window for `OPTIMIZE TABLE` on large or busy sites.
- Keep active-transient cleanup out of schedules unless the application has been tested under cache regeneration load.
- Confirm that object-cache and page-cache purges are acceptable for current traffic.
- On sites with real system cron, continue calling WordPress cron through the host's supported configuration.
- Export cleanup history before reducing retention or uninstalling with data deletion enabled.

