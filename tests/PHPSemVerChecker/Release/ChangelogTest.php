<?php

namespace PHPSemVerChecker\Test\Release;

use PHPSemVerChecker\Release\Changelog;
use PHPSemVerChecker\Test\TestCase;
use RuntimeException;

require_once __DIR__.'/../../../scripts/Changelog.php';

class ChangelogTest extends TestCase
{
	private const CHANGELOG = <<<'MD'
# Changelog

This project follows [Semantic Versioning 2.0.0](http://semver.org/).

## <a name="unreleased"></a>Unreleased
### Added
* New feature

### Fixed
* Bug fix

## <a name="v0.17.0"></a>v0.17.0 (2025-10-30)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.16.0...v0.17.0)
### Added
* Previous feature

## <a name="v0.16.0"></a>v0.16.0 (2023-06-18)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.15.1...v0.16.0)
### Changed
* Previous change
MD;

	public function testPrepareRelease()
	{
		$result = Changelog::prepareRelease(
			self::CHANGELOG."\n",
			'v0.18.0',
			'v0.17.0',
			'2026-12-26',
			'https://github.com/tomzx/php-semver-checker'
		);

		$expected = <<<'MD'
# Changelog

This project follows [Semantic Versioning 2.0.0](http://semver.org/).

## <a name="unreleased"></a>Unreleased

## <a name="v0.18.0"></a>v0.18.0 (2026-12-26)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.17.0...v0.18.0)
### Added
* New feature

### Fixed
* Bug fix

## <a name="v0.17.0"></a>v0.17.0 (2025-10-30)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.16.0...v0.17.0)
### Added
* Previous feature

## <a name="v0.16.0"></a>v0.16.0 (2023-06-18)
[Full Changelog](https://github.com/tomzx/php-semver-checker/compare/v0.15.1...v0.16.0)
### Changed
* Previous change

MD;

		$this->assertSame($expected, $result);
	}

	public function testPrepareReleaseRejectsEmptyUnreleasedSection()
	{
		$changelog = str_replace("### Added\n* New feature\n\n### Fixed\n* Bug fix\n\n", '', self::CHANGELOG."\n");

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('The Unreleased changelog section is empty.');

		Changelog::prepareRelease($changelog, 'v0.18.0', 'v0.17.0', '2026-12-26', 'https://github.com/tomzx/php-semver-checker');
	}

	public function testExtractReleaseNotes()
	{
		$notes = Changelog::extractReleaseNotes(self::CHANGELOG."\n", 'v0.17.0');

		$expected = <<<'MD'
### Added
* Previous feature
MD;

		$this->assertSame($expected, $notes);
	}

	public function testExtractReleaseNotesForPreparedRelease()
	{
		$prepared = Changelog::prepareRelease(
			self::CHANGELOG."\n",
			'v0.18.0',
			'v0.17.0',
			'2026-12-26',
			'https://github.com/tomzx/php-semver-checker'
		);

		$expected = <<<'MD'
### Added
* New feature

### Fixed
* Bug fix
MD;

		$this->assertSame($expected, Changelog::extractReleaseNotes($prepared, 'v0.18.0'));
	}

	public function testExtractReleaseNotesRejectsMissingSection()
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Could not find changelog section for v0.18.0.');

		Changelog::extractReleaseNotes(self::CHANGELOG."\n", 'v0.18.0');
	}
}
