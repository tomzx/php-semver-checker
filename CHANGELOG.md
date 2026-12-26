# Changelog

This project follows [Semantic Versioning 2.0.0](http://semver.org/).

## <a name="unreleased"></a>Unreleased
### Added
* Exclude declarations and members marked with the `@internal` PHPDoc tag from comparison

## <a name="v0.21.0"></a>v0.21.0 (2026-12-26)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.20.0...v0.21.0)
### Added
* `--to-markdown` output option writes reports as Markdown tables
* `compare-package` command downloads two versions of a Packagist package and compares their public API
* `impact` command filters a compare JSON report against a local project to list changes that require action

## <a name="v0.20.0"></a>v0.20.0 (2026-12-26)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.19.0...v0.20.0)
### Added
* Per-file level overrides through `level.file-mapping` regular expression patterns
* `--composer` option infers include and exclude paths from `composer.json` `autoload` and `autoload-dev` sections

### Changed
* Replaced the `hassankhan/config` dependency with an internal configuration loader supporting JSON, YAML, and PHP files

## <a name="v0.19.0"></a>v0.19.0 (2026-12-26)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.18.0...v0.19.0)
### Added
* Supertype-aware method rules: added/removed methods that exist in a supertype report PATCH (V253-V266), and class parent changes that preserve all methods report PATCH (V267)
* Report options: `--levels` filters and orders displayed levels, `--to-file` writes the text report to a file, and `--to-html` writes an HTML report to a folder
* `compare` skips files that fail to parse and reports them as parse errors instead of aborting

### Changed
* All files are now scanned during comparison so supertype information from unchanged files is available

## <a name="v0.18.0"></a>v0.18.0 (2026-12-26)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.17.0...v0.18.0)
### Added
* Final class rules: method added (V017, V018, V030), method removed (V022), method parameter added (V021), method parameter removed (V118, V119, V120), method parameter typing added (V121, V122, V123), method parameter typing removed (V124, V125, V126), method parameter default added (V127, V128, V129), method parameter default removed (V130, V131, V132), method parameter default value changed (V133, V134, V135)
* New constructor rules: V012 and V013 for classes, V044 and V045 for traits
* Return type rules for functions, class/interface/trait methods (V136-V147)
* Visibility change rules for methods, properties and constants, narrowed (V148, V161, V163, V165, V208) and widened (V149, V162, V164, V166, V209)
* Method modifier rules: static added/removed (V167-V172), final added/removed (V173-V176), abstract added/removed (V177-V180)
* Property rules: type added/removed/changed (V181-V186), default value changed (V187, V188), static added/removed (V189-V192), readonly added/removed (V193, V194, V242, V243)
* Class modifier rules: final added/removed (V195, V196), abstract added/removed (V197, V198), readonly added/removed (V199, V200)
* Constant rules for classes and interfaces: added/removed (V201-V206, V210, V211), value changed (V207, V212)
* Inheritance rules: class parent changed (V213), class interface removed/added (V214, V215), interface parent added/removed (V216, V217)
* Parameter by-ref added/removed rules (V218-V225) and variadic added/removed rules (V226-V233)
* Enum support: enums are now scanned and enum rules implemented (V234-V241)
* Trait constant rules: added/removed (V244-V249), value changed (V250), and visibility narrowed/widened (V251, V252)
* Enum methods and constants are now analyzed

### Changed
* V018 (final class protected method added) level changed from MINOR to PATCH as agreed in issue #49
* Bumped minimum PHP version to ^8.2 to follow currently supported PHP versions
* Removed PHP 8.1 from CI check
* Bumped nikic/php-parser to ^5.9 to support PHP 8.6 and added PHP 8.6 to CI checks
* Updated CI workflow to the latest GitHub Actions versions
* Automated the release process with `scripts/release.php` and changelog-derived GitHub release notes

### Fixed
* Class/trait/interface name case changed (V154, V155, V153) no longer reported when another change occurred on the same declaration
* Support intersection types and DNF types when comparing parameter and return types
* Compare array node properties structurally so identical array default values are no longer reported as changed
* Class constant visibility changes and value changes on non-public constants no longer fail with an undefined code mapping
* Use explicit nullable parameter types to avoid PHP 8.4+ deprecation notices
* Updated `symfony/yaml` to a patched version for CVE-2026-123792

## <a name="v0.17.0"></a>v0.17.0 (2025-10-30)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.16.0...v0.17.0)
### Added
* Build .phar with GitHub Actions

### Changed
* Bumped minimum PHP version to ^8.1
* Bumped nikic/php-parser to ^5.2 to support PHP 8.4
* Removed PHP 7.3/7.4 from CI check

## <a name="v0.16.0"></a>v0.16.0 (2023-06-18)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.15.1...v0.16.0)
### Changed
* Added strict typing
* Bumped minimum PHP version to ^8.0
* Added support for union type comparison
* Bumped symfony/console to ^6.0
* Bumped symfony/yaml to ^6.0

## <a name="v0.15.1"></a>v0.15.1 (2021-12-30)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.15.0...v0.15.1)
### Changed
* Bumped hassankhan/config to ^3.0.0

### Fixed
* Apply typing to `Report` class

### Removed
* Deprecation warnings suppression

## <a name="v0.15.0"></a>v0.15.0 (2021-11-07)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.14.0...v0.15.0)
### Added
* Add support for PHP 8.0, 8.1
* Use of GitHub actions for CI

### Changed
* PHP minimum version from >=7.2.29 to >=7.3

### Removed
* Drop support for PHP 7.2
* Use of travis-ci for CI

## <a name="v0.14.0"></a>v0.14.0 (2020-04-17)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.13.0...v0.14.0)
### Added
* [#100] Add support for PHP 7.4

### Removed
* Drop support for PHP 5.6, 7.0, 7.1 and hhvm

## <a name="v0.13.0"></a>v0.13.0 (2019-04-19)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.12.1...v0.13.0)
### Added
* [#99] Add support for class [V154], class method [V150, V156, V157, V151, V152, V158, V159], function [V160], interface [V153] and trait [V155] case change

### Changed
* Update V059 level from PATCH to MAJOR

### Fixed
* [#94] PHP 7.1 nullable types not supported

## <a name="v0.12.1"></a>v0.12.1 (2018-02-08)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.12.0...v0.12.1)
### Changed
* Remove dependency to herrera-io/phar-update in box.json

## <a name="v0.12.0"></a>v0.12.0 (2018-02-08)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.11.0...v0.12.0)
### Changed
* Update composer outdated dependencies

### Removed
* Remove the self-update command

## <a name="v0.11.0"></a>v0.11.0 (2017-12-09)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.10.0...v0.11.0)
### Added
* Add support for PHP 7.0/7.1/7.2 during parsing of files

### Changed
* Update nikic/php-parser from ~2.0 to ^3.1
* Update all dependencies to use the caret instead of the tilde

## <a name="v0.10.0"></a>v0.10.0 (2016-05-13)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.9.1...v0.10.0)
### Added
* Add support to check for function, class/interface/trait methods signature:
	* Parameter added/removed
	* Parameter typing added/removed
	* Parameter default added/removed
	* Parameter default value changed

### Changed
* [#83] Removing method default parameter value should generate MAJOR level entry
* Update V018, V021 level from PATCH to MINOR
* Update V059 level from MAJOR to PATCH

## <a name="v0.9.1"></a>v0.9.1 (2016-02-11)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.9.0...v0.9.1)
### Changed
* Update dependency hassankhan/config from ~0.9 to ~0.10 to support .dist extensions.

## <a name="v0.9.0"></a>v0.9.0 (2016-01-27)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.8.1...v0.9.0)
### Changed
* Update dependency tomzx/finder from ~0.1@dev to ~0.1.
* Update dependencies symfony/console and symfony/yaml to support ~3.0.
* Update dependency hassankhan/config from ~0.8 to ~0.9 to support symfony/yaml ~3.0.
* [#79] Update nikic/php-parser from ~1.3 to ~2.0 to support PHP 7

## <a name="v0.8.1"></a>v0.8.1 (2016-01-23)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.8.0...v0.8.1)
### Fixed
* [#75] InputMerger not merging options with defaults properly

## <a name="v0.8.0"></a>v0.8.0 (2016-01-23)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.7.0...v0.8.0)
### Added
* `php-semver-checker` can now be called from `vendor/bin/php-semver-checker`
*  Add ProgressScanner to manage progress of scan jobs (thanks to @nochso)
* [#67] Support CLI parameters in the configuration file (thanks to @nochso)

## <a name="v0.7.0"></a>v0.7.0 (2015-06-25)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.6.3...v0.7.0)
### Added
* Support for configuration in php, ini, xml, json and yaml through hassankhan/config

### Changed
* Update nikic/php-parser dependency to use ~1.3

## <a name="v0.6.3"></a>v0.6.3 (2015-06-18)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.6.2...v0.6.3)
### Changed
* Depend on symfony/console ~2.7 instead of 2.7.*@dev since it is now Symfony's LTS
* Update V018 and V021 level from MINOR to PATCH
* Update V059 level from PATCH to MAJOR

### Fixed
* [#62] PHP Notice for an Unknown operation

## <a name="v0.6.2"></a>v0.6.2 (2015-05-19)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.6.1...v0.6.2)
### Changed
* [#60] [V032] Adding an interface is now a MINOR increment (was a MAJOR increment)

## <a name="v0.6.1"></a>v0.6.1 (2015-05-03)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.6.0...v0.6.1)
### Changed
* Use : instead of # to allow IDE's such as PHPStorm to link to the line of code

### Fixed
* [#56] Reporter will output a path/location for files that were removed

## <a name="v0.6.0"></a>v0.6.0 (2015-05-03)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.5.0...v0.6.0)
### Changed
* [#23] source-before/source-after arguments are now optional through --include-before/--include-after
* [#45] Replaced File_Iterator with Symfony Finder

## <a name="v0.5.0"></a>v0.5.0 (2015-05-02)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.4.1...v0.5.0)
### Added
* [#3] Make operation impact level configurable
* [#25] Display property visibility in compare report
* [#26] Display method visibility in compare report
* [#32] Generate output in JSON
* Added support for self-updating the .phar file

### Fixed
* Function target would output namespace\function::function instead of namespace\function

## <a name="v0.4.1"></a>v0.4.1 (2015-01-15)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.4.0...v0.4.1)
### Removed
* Pre-processing progress message

## <a name="v0.4.0"></a>v0.4.0 (2015-01-15)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.3.0...v0.4.0)
### Added
* Source filtering, which greatly improves scanning a large code repository

## <a name="v0.3.0"></a>v0.3.0 (2015-01-14)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.2.0...v0.3.0)
### Added
* [#5] Semantic versioning on class/trait properties

### Changed
* Improvement to the `box.json` configuration to enable compactors and compression

## <a name="v0.2.0"></a>v0.2.0 (2015-01-14)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.1.0...v0.2.0)
### Added
* [#17] Initial implementation of codes to identify verification rules
* Support for building `phar`

#### Rules
* [#7] Adding private class/trait methods should generated a PATCH level
* Adding/Removing traits public/protected method should generate a MAJOR level
* Adding public/protected class methods should generate a MAJOR level.
* [#10] Adding methods to an interface should generate a MAJOR

## <a name="v0.1.0"></a>v0.1.0 (2015-01-11)

Initial release
