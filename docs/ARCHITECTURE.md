# Architecture

Velocity Optimizer uses a small composition root and independent services. It deliberately ships without Composer, a JavaScript framework, remote assets, telemetry, or front-end runtime code.

## Request flow

1. `velocity-optimizer.php` defines immutable paths, registers the loader, and starts `Plugin` on `plugins_loaded`.
2. `Plugin` constructs services and registers their WordPress hooks.
3. `Admin` renders read-only initial data through templates.
4. `Assets` loads scoped CSS and vanilla JavaScript only on plugin screens; the toolbar receives its own tiny assets.
5. `Ajax` authenticates every mutation through `Security`, delegates work, records a result through `Logger`, and returns structured JSON.
6. `Database` owns cleanup SQL and uses a per-site option lock. It never trusts a request-supplied table or column identifier.
7. `Cache` detects runtime APIs and calls only registered adapters. It does not recursively delete cache directories.
8. `Scheduler` runs enabled safe modules, optionally purges cache and emails a report, then prunes old logs.

## Data model

Settings live in `velocity_optimizer_settings` with autoload disabled. Health analysis is cached for two minutes in the `velocity_optimizer_snapshot` transient and invalidated after changes.

History is stored in `{prefix}velocity_optimizer_logs` with indexes on date, user, and status. Details are JSON and intended for diagnostics, while common reporting fields remain first-class columns.

## Safety boundaries

- Administration requires `manage_options` by default and can be changed with `velocity_optimizer_capability`.
- Every AJAX action requires an authenticated WordPress nonce and capability check.
- Cleanup module keys are allowlisted.
- SQL values are prepared. Dynamic identifiers come only from trusted WordPress table properties or validated `SHOW TABLE STATUS` results.
- Spreadsheet exports neutralise formula-leading characters.
- A stale-aware atomic option lock prevents overlapping database cleanup.
- Active transient deletion and table optimisation are visibly marked aggressive and excluded from schedules by default.
- Uninstall removes stored settings/history only after explicit opt-in.

## Extension points

- `velocity_optimizer_capability` — change the required administration capability.
- `velocity_optimizer_cache_adapters` — register another runtime cache detector and purge callback.
- `velocity_optimizer_sanitized_settings` — extend validated settings.
- `velocity_optimizer_after_cleanup` — react after a database module succeeds.
- `velocity_optimizer_after_cache_purge` — inspect adapter results.
- `velocity_optimizer_settings_updated` — react to a complete validated settings update.
- `velocity_optimizer_loaded` — access the plugin composition root.

