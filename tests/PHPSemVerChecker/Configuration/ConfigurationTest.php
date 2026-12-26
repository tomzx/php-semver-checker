<?php

namespace PHPSemVerChecker\Test\Configuration;

use PHPSemVerChecker\Configuration\Configuration;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPUnit\Framework\TestCase;

class ConfigurationTest extends TestCase
{
	/**
	 * @var \PHPSemVerChecker\Configuration\Configuration
	 */
	protected $config;

	protected function setUp(): void
	{
		$this->config = new Configuration([__DIR__.'/../../fixtures/configuration/php-semver-checker.json']);
	}

	public function testGet()
	{
		$this->assertEquals('src', $this->config->get('include-before'));
	}

	public function testGetDefault()
	{
		$this->assertEquals('default', $this->config->get('missing key', 'default'));
	}

	public function testSet()
	{
		$unique = new \stdClass();
		$this->config->set('any key', $unique);
		$this->assertEquals($unique, $this->config->get('any key'));
	}

	public function testGetLevelMapping(){
		$levelMapping = $this->config->getLevelMapping();
		$this->assertTrue(is_array($levelMapping));
		$this->assertEquals($levelMapping['V001'], Level::PATCH);
		$this->assertEquals($levelMapping['V006'], Level::MAJOR);
	}

	public function testGetFileLevelMapping()
	{
		$path = sys_get_temp_dir().'/psvc-config-'.uniqid().'.json';
		file_put_contents($path, json_encode([
			'level' => [
				'file-mapping' => [
					'#Console/Commands/#' => ['V006' => 'MINOR', 'V010' => 'PATCH'],
				],
			],
		]));

		try {
			$config = new Configuration($path);
			$fileMapping = $config->getFileLevelMapping();

			$this->assertSame([
				'#Console/Commands/#' => [
					'V006' => Level::MINOR,
					'V010' => Level::PATCH,
				],
			], $fileMapping);
		} finally {
			unlink($path);
		}
	}

	public function testInvalidFileMappingPatternThrows()
	{
		$path = sys_get_temp_dir().'/psvc-config-'.uniqid().'.json';
		file_put_contents($path, json_encode([
			'level' => [
				'file-mapping' => [
					'not-a-valid-regex' => ['V006' => 'MINOR'],
				],
			],
		]));

		try {
			$this->expectException(\InvalidArgumentException::class);
			$this->expectExceptionMessage('Invalid file mapping pattern:');
			new Configuration($path);
		} finally {
			unlink($path);
		}
	}
}
