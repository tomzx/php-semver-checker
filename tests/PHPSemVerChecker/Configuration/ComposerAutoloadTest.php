<?php

namespace PHPSemVerChecker\Test\Configuration;

use PHPSemVerChecker\Configuration\ComposerAutoload;
use PHPSemVerChecker\Test\TestCase;
use RuntimeException;

class ComposerAutoloadTest extends TestCase
{
	private $directory;

	protected function setUp(): void
	{
		parent::setUp();
		$this->directory = sys_get_temp_dir().'/php-semver-checker-composer-test-'.uniqid();
		mkdir($this->directory, 0777, true);
	}

	protected function tearDown(): void
	{
		if (is_dir($this->directory)) {
			@unlink($this->directory.'/composer.json');
			@rmdir($this->directory);
		}
		parent::tearDown();
	}

	private function writeComposer(array $data): string
	{
		$path = $this->directory.'/composer.json';
		file_put_contents($path, json_encode($data));
		return $path;
	}

	public function testExtractsAutoloadIncludeAndAutoloadDevExcludePaths()
	{
		$path = $this->writeComposer([
			'autoload' => [
				'psr-4' => ['App\\' => 'src/', 'Other\\' => ['lib/', './modules/']],
				'psr-0' => ['Legacy_' => 'legacy\\'],
				'classmap' => ['database/'],
				'files' => ['helpers.php'],
			],
			'autoload-dev' => [
				'psr-4' => ['Tests\\' => 'tests/'],
			],
		]);

		$autoload = ComposerAutoload::fromFile($path);

		$this->assertFalse($autoload->includesRoot());
		$this->assertSame(['src', 'lib', 'modules', 'legacy', 'database', 'helpers.php'], $autoload->getIncludePaths());
		$this->assertSame(['tests'], $autoload->getExcludePaths());
	}

	public function testDetectsAutoloadRoot()
	{
		$path = $this->writeComposer([
			'autoload' => [
				'psr-4' => ['App\\' => ''],
			],
			'autoload-dev' => [
				'psr-4' => ['Tests\\' => 'tests/'],
			],
		]);

		$autoload = ComposerAutoload::fromFile($path);

		$this->assertTrue($autoload->includesRoot());
		$this->assertSame([], $autoload->getIncludePaths());
		$this->assertSame(['tests'], $autoload->getExcludePaths());
	}

	public function testMissingComposerFileThrows()
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Composer file not found:');

		ComposerAutoload::fromFile($this->directory.'/missing.json');
	}
}
