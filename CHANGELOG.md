# Changelog

All notable changes to this project will be documented in this file, per [the Keep a Changelog standard](http://keepachangelog.com/) and will adhere to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [1.8.0] - 2026-12-09

### Added

- Synced with upstream `10up/wp-framework` 1.4.0: build-time class-loader cache, documentation, and PHPCS test exceptions.
- `vendor/bin/tenup-framework-generate-class-cache <dir> [<dir> …]` builds a class-loader cache at build time, and `get_classes()` reads it on any host, WordPress VIP included. Discovery runs as before when there's no prebuilt cache.
- `Features\MenuCrumbs` builds breadcrumbs from a navigation menu location. It resolves posts, terms and post type archives, adds optional network-origin crumbs on multisite, and returns only the homepage crumb on the front page.

### Changed

- Minimum required PHP version is now 8.2.
- Updated development dependencies (PHPStan 2.3, Slevomat 8.22, `spatie/php-structure-discoverer` 2.4, Illuminate 13). Dropped the pinned `phpcompatibility/php-compatibility` dev branch that blocked `composer update`.

### Fixed

- Post type archive menu items are resolved whether their object ID is the admin placeholder (`-1`) or `0`, as stored by WP-CLI and programmatic menu creation.
- The multisite main-site crumb reports the actual main site ID instead of a hardcoded `1`.
- The front page returns a single homepage crumb instead of the homepage plus a duplicate front page crumb.
- Code style and static analysis issues across `Env`, `Facades\WordPress`, `Filters\QueryFilters` and `Filters\RunOnce`; PHPCS and PHPStan level 10 are clean again.

### Security

- Meta filter values are escaped before being interpolated into the `Filters\QueryFilters` SQL.

## [1.7.0] - 2026-04-16

### Added

- Added `Env` class to provide methods to interact with the WordPress environment.
- Added `.editorconfig` file to provide consistent coding styles across different editors and IDEs.
- Adds docs to existing classes.

## [1.6.0] - 2026-01-12

### Added

- Callable condition to `Filters\RunOnce` methods to allow conditional execution of the once-only filters and actions.

### Changed

- Improve search filter handling for `Filters\QueryFilters`.

## [1.5.0] - 2025-09-22

### Added

- New `Filters\QueryFilters` to abstract filters into a configuration that is then used for querying and frontend templates without any specific knowledge. It provides cross-filter filtering with possible values out of existing options and other filter features. This is still in experimental fase with only the filters for the frontend.

## [1.4.0] - 2025-08-01

### Added

- New `Filters\RunOnce` class to provide methods for creating actions and filters that only run once.

## [1.3.0] - 2025-07-29

### Added

- New `WordPress` facade class to provide static methods for interacting with WordPress functions that may vary under certain plugins and conditions, like i18n plugins.

## [1.2.0] - 2025-03-20
### Changed
- Lowered the minimum required PHP version from 8.3 to 8.2 (props [@s3rgiosan](https://github.com/s3rgiosan) via [#8](https://github.com/10up/wp-framework/pull/8)).

## [1.1.0] - 2025-03-13
### Added
- Asset loading functionality (props [@darylldoyle](https://github.com/darylldoyle), [@darylldoyle](https://github.com/darylldoyle) via [#5](https://github.com/10up/wp-framework/pull/5)).

### Changed
- Use project-based lint commands instead of global reference (props [@claytoncollie](https://github.com/claytoncollie) in [#2](https://github.com/10up/wp-framework/pull/2)).
- Specify `WordPress.WP.I18n.MissingTranslatorsComment` rule in AbstractTaxonomy class (props [@s3rgiosan](https://github.com/s3rgiosan), [@darylldoyle](https://github.com/darylldoyle) via [#4](https://github.com/10up/wp-framework/pull/4)).

## [1.0.0] - 2025-01-09
- Base repo and readme creation

[Unreleased]: https://github.com/10up/wp-framework/compare/trunk...develop
[1.7.0]: https://github.com/10up/wp-framework/compare/1.6.0...1.7.0
[1.6.0]: https://github.com/10up/wp-framework/compare/1.5.0...1.6.0
[1.5.0]: https://github.com/10up/wp-framework/compare/1.4.0...1.5.0
[1.4.0]: https://github.com/10up/wp-framework/compare/1.3.0...1.4.0
[1.3.0]: https://github.com/10up/wp-framework/compare/1.2.0...1.3.0
[1.2.0]: https://github.com/10up/wp-framework/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/10up/wp-framework/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/10up/wp-framework/commit/341fc55c8abf302380ad0d1e269b13366bdd710a
