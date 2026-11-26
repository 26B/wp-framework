# Changelog

All notable changes to this project will be documented in this file, per [the Keep a Changelog standard](http://keepachangelog.com/) and will adhere to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [1.8.0] - 2026-11-26

### Added

- Synced with upstream `10up/wp-framework` 1.4.0.
- `vendor/bin/tenup-framework-generate-class-cache <dir> [<dir> …]` builds a class-loader cache at build time, and `get_classes()` reads it on any host, WordPress VIP included. Discovery runs as before when there's no prebuilt cache.

### Changed

- Minimum required PHP version is now 8.2.
- Code style and static analysis are clean again (PHPCS and PHPStan level 10). Meta filter values are escaped before being added to the query.
- Updated development dependencies (PHPStan 2.3, Slevomat 8.22, `spatie/php-structure-discoverer` 2.4, Illuminate 13). Dropped the pinned `phpcompatibility/php-compatibility` dev branch that blocked `composer update`.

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
