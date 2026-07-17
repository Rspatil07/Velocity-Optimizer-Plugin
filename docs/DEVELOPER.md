# Developer guide

## Folder responsibilities

- `includes/` contains one class per responsibility.
- `templates/` contains escaped admin presentation only.
- `assets/css/admin.css` and `assets/js/admin.js` are readable sources.
- `.min.css` and `.min.js` are the production files enqueued by WordPress.
- `uninstall.php` is intentionally standalone because plugin classes may not be loaded during deletion.

## Add a cache adapter

Use the adapter filter and return a label plus two callables:

```php
add_filter(
    'velocity_optimizer_cache_adapters',
    function ( $adapters ) {
        $adapters['my_cache'] = array(
            'label'  => 'My Cache',
            'detect' => function () {
                return function_exists( 'my_cache_purge_all' );
            },
            'purge'  => function () {
                my_cache_purge_all();
            },
        );

        return $adapters;
    }
);
```

The purge callback may throw an exception; the adapter result will be reported without preventing later adapters from running.

## Change permissions

```php
add_filter(
    'velocity_optimizer_capability',
    function () {
        return 'manage_network_options';
    }
);
```

Changing this capability affects menus, AJAX, toolbar actions, exports, and the dashboard widget.

## Build production assets

Readable assets are committed next to production assets. Any standards-compliant CSS/JavaScript minifier can regenerate the `.min` files. Do not change only a minified file; the readable source remains canonical.

## Suggested release checks

1. Run PHP syntax checks with the minimum and current supported PHP versions.
2. Run WordPress Coding Standards through PHPCS.
3. Run JavaScript syntax checks and linting.
4. Activate on a clean single site and on multisite.
5. Test every module with zero rows and with sample rows.
6. Test concurrent cleanup requests and stale-lock recovery.
7. Test each available cache adapter against its current public API.
8. Test WP-Cron with safe and aggressive modes.
9. Verify CSV/JSON exports and invalid imports.
10. Verify uninstall with data preservation on and off.

