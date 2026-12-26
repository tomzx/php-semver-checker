<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Configuration;

use JsonException;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;

class Config
{
	/**
	 * @var array
	 */
	protected $data = [];

	/**
	 * @param string|array $paths Configuration file path(s). Prefix a path with
	 *                            "?" to make it optional.
	 */
	public function __construct($paths = [])
	{
		if (is_string($paths)) {
			$paths = [$paths];
		}
		if ( ! is_array($paths)) {
			throw new RuntimeException('Configuration paths must be a string or an array of strings.');
		}

		foreach ($paths as $path) {
			if ( ! is_string($path)) {
				throw new RuntimeException('Configuration paths must be strings.');
			}
			$optional = str_starts_with($path, '?');
			if ($optional) {
				$path = substr($path, 1);
			}
			if ( ! is_file($path)) {
				if ($optional) {
					continue;
				}
				throw new RuntimeException(sprintf('Configuration file not found: %s', $path));
			}

			$contents = $this->parseFile($path);
			$this->data = array_replace_recursive($this->data, $contents);
		}
	}

	/**
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get(string $key, $default = null)
	{
		if (array_key_exists($key, $this->data)) {
			return $this->data[$key];
		}

		$value = $this->data;
		foreach (explode('.', $key) as $segment) {
			if ( ! is_array($value) || ! array_key_exists($segment, $value)) {
				return $default;
			}
			$value = $value[$segment];
		}

		return $value;
	}

	/**
	 * @param string $key
	 * @param mixed  $value
	 */
	public function set(string $key, $value): void
	{
		$segments = explode('.', $key);
		$current = &$this->data;
		foreach ($segments as $index => $segment) {
			if ($index === count($segments) - 1) {
				$current[$segment] = $value;
				return;
			}
			if ( ! isset($current[$segment]) || ! is_array($current[$segment])) {
				$current[$segment] = [];
			}
			$current = &$current[$segment];
		}
	}

	/**
	 * @return array
	 */
	public function all(): array
	{
		return $this->data;
	}

	/**
	 * @return array
	 */
	private function parseFile(string $path): array
	{
		$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		if ($extension === 'dist') {
			$extension = strtolower(pathinfo(substr($path, 0, -5), PATHINFO_EXTENSION));
		}

		switch ($extension) {
			case 'json':
				$contents = file_get_contents($path);
				if ($contents === false) {
					throw new RuntimeException(sprintf('Could not read configuration file: %s', $path));
				}
				try {
					$parsed = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
				} catch (JsonException $exception) {
					throw new RuntimeException(sprintf('Could not parse JSON configuration file %s: %s', $path, $exception->getMessage()), 0, $exception);
				}
				if ( ! is_array($parsed)) {
					throw new RuntimeException(sprintf('Configuration file %s must contain an object.', $path));
				}
				return $parsed;

			case 'yml':
			case 'yaml':
				$parsed = Yaml::parseFile($path);
				if ($parsed === null) {
					return [];
				}
				if ( ! is_array($parsed)) {
					throw new RuntimeException(sprintf('Configuration file %s must contain a mapping.', $path));
				}
				return $parsed;

			case 'php':
				$parsed = require $path;
				if ( ! is_array($parsed)) {
					throw new RuntimeException(sprintf('PHP configuration file %s must return an array.', $path));
				}
				return $parsed;

			default:
				throw new RuntimeException(sprintf('Unsupported configuration format: %s', $path));
		}
	}
}
