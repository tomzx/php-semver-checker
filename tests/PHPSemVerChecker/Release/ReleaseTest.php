<?php

namespace PHPSemVerChecker\Test\Release;

use PHPSemVerChecker\Release\Release;
use PHPSemVerChecker\Test\TestCase;
use RuntimeException;

require_once __DIR__.'/../../../scripts/Release.php';

class ReleaseTest extends TestCase
{
	public function testNormalizeVersion()
	{
		$this->assertSame('v0.18.0', Release::normalizeVersion('0.18.0'));
		$this->assertSame('v0.18.0', Release::normalizeVersion('v0.18.0'));
	}

	public function testNormalizeVersionRejectsInvalidVersion()
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Version must use the X.Y.Z format.');

		Release::normalizeVersion('0.18');
	}

	public function testNextBranchAlias()
	{
		$this->assertSame('0.19-dev', Release::nextBranchAlias('v0.18.0', '0.18-dev'));
		$this->assertSame('0.19-dev', Release::nextBranchAlias('v0.18.1', '0.19-dev'));
		$this->assertSame('1.1-dev', Release::nextBranchAlias('v1.0.0', '0.18-dev'));
	}

	public function testUpdateComposerBranchAlias()
	{
		$composerJson = file_get_contents(__DIR__.'/../../../composer.json');
		$this->assertIsString($composerJson);

		$updated = Release::updateComposerBranchAlias($composerJson, '0.19-dev');

		$this->assertStringContainsString('"dev-master": "0.19-dev"', $updated);
		$this->assertSame($updated, Release::updateComposerBranchAlias($updated, '0.19-dev'));
	}

	public function testComposerContentHashMatchesLockFile()
	{
		$composerJson = file_get_contents(__DIR__.'/../../../composer.json');
		$composerLock = file_get_contents(__DIR__.'/../../../composer.lock');
		$this->assertIsString($composerJson);
		$this->assertIsString($composerLock);
		$this->assertSame(1, preg_match('/"content-hash": "([0-9a-f]{32})"/', $composerLock, $matches));

		$this->assertSame($matches[1], Release::composerContentHash($composerJson));
	}

	public function testUpdateLockContentHash()
	{
		$composerJson = file_get_contents(__DIR__.'/../../../composer.json');
		$composerLock = file_get_contents(__DIR__.'/../../../composer.lock');
		$this->assertIsString($composerJson);
		$this->assertIsString($composerLock);

		$updatedComposerJson = Release::updateComposerBranchAlias($composerJson, '0.19-dev');
		$updatedLock = Release::updateLockContentHash($composerLock, $updatedComposerJson);
		$expectedHash = Release::composerContentHash($updatedComposerJson);

		$this->assertStringContainsString('"content-hash": "'.$expectedHash.'"', $updatedLock);
	}
}
