<?php

namespace PHPSemVerChecker\Test\Configuration;

use PHPSemVerChecker\Configuration\Config;
use PHPSemVerChecker\Test\TestCase;
use RuntimeException;

class ConfigTest extends TestCase
{
	private $directory;

	protected function setUp(): void
	{
		parent::setUp();
		$this->directory = sys_get_temp_dir().'/php-semver-checker-config-test-'.uniqid();
		mkdir($this->directory, 0777, true);
	}

	protected function tearDown(): void
	{
		if (is_dir($this->directory)) {
			foreach (glob($this->directory.'/*') ?: [] as $file) {
				@unlink($file);
			}
			@rmdir($this->directory);
		}
		parent::tearDown();
	}

	public function testLoadsJsonAndYamlWithOverrides()
	{
		file_put_contents($this->directory.'/base.yml', <<<'YAML'
include-before: base-dir
level:
  mapping:
    V001: PATCH
YAML
		);
		file_put_contents($this->directory.'/override.json', json_encode([
			'include-before' => 'override-dir',
			'extra' => true,
			'level' => ['mapping' => ['V006' => 'MINOR']],
		]));

		$config = new Config([
			'?'.$this->directory.'/missing.yml',
			$this->directory.'/base.yml',
			$this->directory.'/override.json',
		]);

		$this->assertSame('override-dir', $config->get('include-before'));
		$this->assertTrue($config->get('extra'));
		$this->assertSame('PATCH', $config->get('level.mapping.V001'));
		$this->assertSame('MINOR', $config->get('level.mapping.V006'));
	}

	public function testGetAndSetUseDotNotation()
	{
		$config = new Config([]);
		$config->set('level.mapping.V001', 'PATCH');

		$this->assertSame('PATCH', $config->get('level.mapping.V001'));
		$this->assertSame('fallback', $config->get('level.mapping.V002', 'fallback'));
		$this->assertSame([], $config->get('missing.list', []));
	}

	public function testMissingRequiredFileThrows()
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Configuration file not found:');

		new Config($this->directory.'/missing.json');
	}

	public function testUnsupportedFormatThrows()
	{
		file_put_contents($this->directory.'/config.txt', 'hello');

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Unsupported configuration format:');

		new Config($this->directory.'/config.txt');
	}
}
