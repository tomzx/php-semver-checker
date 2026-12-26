<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Configuration;

use PHPSemVerChecker\SemanticVersioning\Level;

class Configuration
{
	/**
	 * @var array
	 */
	protected $mapping = [];
	/**
	 * @var array
	 */
	protected $fileMapping = [];
	/**
	 * @var \PHPSemVerChecker\Configuration\Config
	 */
	protected $config;

	/**
	 * @param string|array $path
	 */
	public function __construct($path)
	{
		$this->config = new Config($path);
		$mapping = $this->get('level.mapping', []);
		if ( ! is_array($mapping)) {
			throw new \InvalidArgumentException('level.mapping must be a map of rule codes to levels.');
		}
		$fileMapping = $this->get('level.file-mapping', []);
		if ( ! is_array($fileMapping)) {
			throw new \InvalidArgumentException('level.file-mapping must be a map of patterns to rule mappings.');
		}
		$this->extractMapping($mapping);
		$this->extractFileMapping($fileMapping);
	}

	/**
	 * @param string|array $file
	 * @return \PHPSemVerChecker\Configuration\Configuration
	 */
	public static function fromFile($file): Configuration
	{
		return new Configuration($file);
	}

	/**
	 * @param string $name
	 * @return \PHPSemVerChecker\Configuration\Configuration
	 */
	public static function defaults(string $name): Configuration
	{
		return self::fromFile(['?' . $name . '.yml.dist', '?' . $name . '.yml']);
	}

	/**
	 * @param array $mapping
	 */
	protected function extractMapping(array $mapping)
	{
		foreach ($mapping as $code => $level) {
			$mapping[$code] = self::parseLevel($level, sprintf('level mapping for %s', $code));
		}
		$this->mapping = $mapping;
	}

	/**
	 * @param array $fileMapping
	 */
	protected function extractFileMapping(array $fileMapping)
	{
		$mapping = [];
		foreach ($fileMapping as $pattern => $overrides) {
			if ( ! is_string($pattern) || @preg_match($pattern, '') === false) {
				throw new \InvalidArgumentException(sprintf('Invalid file mapping pattern: %s', $pattern));
			}
			if ( ! is_array($overrides)) {
				throw new \InvalidArgumentException(sprintf('File mapping for pattern %s must be a map of rule codes to levels.', $pattern));
			}
			$mapping[$pattern] = [];
			foreach ($overrides as $code => $level) {
				$mapping[$pattern][$code] = self::parseLevel($level, sprintf('file mapping for %s in %s', $code, $pattern));
			}
		}
		$this->fileMapping = $mapping;
	}

	/**
	 * @param mixed  $level
	 * @param string $description
	 * @return int
	 */
	private static function parseLevel($level, string $description): int
	{
		if (is_int($level)) {
			if (in_array($level, [Level::NONE, Level::PATCH, Level::MINOR, Level::MAJOR], true)) {
				return $level;
			}
			throw new \InvalidArgumentException(sprintf('Invalid %s: %d', $description, $level));
		}
		if ( ! is_string($level) || ! in_array(strtoupper($level), ['NONE', 'PATCH', 'MINOR', 'MAJOR'], true)) {
			throw new \InvalidArgumentException(sprintf('Invalid %s: %s', $description, is_scalar($level) ? (string) $level : gettype($level)));
		}
		return Level::fromString($level);
	}

	/**
	 * @return array
	 */
	public function getLevelMapping(): array
	{
		return $this->mapping;
	}

	/**
	 * @return array
	 */
	public function getFileLevelMapping(): array
	{
		return $this->fileMapping;
	}

	/**
	 * @param string     $key
	 * @param mixed|null $default
	 * @return array|mixed|null
	 */
	public function get(string $key, $default = null)
	{
		return $this->config->get($key, $default);
	}

	/**
	 * @param string $key
	 * @param mixed  $value
	 */
	public function set(string $key, $value)
	{
		$this->config->set($key, $value);
	}

	/**
	 * Merge this configuration with an associative array.
	 *
	 * Note that dot notation is used for keys.
	 *
	 * @param array $data
	 */
	public function merge(array $data)
	{
		foreach ($data as $key => $value) {
			$this->set($key, $value);
		}
	}
}
