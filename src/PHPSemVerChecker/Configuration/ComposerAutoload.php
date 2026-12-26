<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Configuration;

use JsonException;
use RuntimeException;

class ComposerAutoload
{
	/**
	 * @var string[]
	 */
	protected $includePaths = [];
	/**
	 * @var string[]
	 */
	protected $excludePaths = [];
	/**
	 * @var bool
	 */
	protected $includesRoot = false;

	/**
	 * @param string $path
	 * @return self
	 */
	public static function fromFile(string $path): self
	{
		if ( ! is_file($path)) {
			throw new RuntimeException(sprintf('Composer file not found: %s', $path));
		}
		$contents = file_get_contents($path);
		if ($contents === false) {
			throw new RuntimeException(sprintf('Could not read composer file: %s', $path));
		}
		try {
			$composer = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException $exception) {
			throw new RuntimeException(sprintf('Could not parse composer file %s: %s', $path, $exception->getMessage()), 0, $exception);
		}
		if ( ! is_array($composer)) {
			throw new RuntimeException(sprintf('Composer file %s must contain an object.', $path));
		}

		$instance = new self();
		$includePaths = self::extractPaths($composer['autoload'] ?? []);
		if (in_array('', $includePaths, true)) {
			$instance->includesRoot = true;
		} else {
			$instance->includePaths = array_values(array_filter($includePaths, static fn (string $path): bool => $path !== ''));
		}
		$excludePaths = self::extractPaths($composer['autoload-dev'] ?? []);
		$instance->excludePaths = array_values(array_filter($excludePaths, static fn (string $path): bool => $path !== ''));

		return $instance;
	}

	/**
	 * @return string[]
	 */
	public function getIncludePaths(): array
	{
		return $this->includePaths;
	}

	/**
	 * @return bool
	 */
	public function includesRoot(): bool
	{
		return $this->includesRoot;
	}

	/**
	 * @return string[]
	 */
	public function getExcludePaths(): array
	{
		return $this->excludePaths;
	}

	/**
	 * @param mixed $autoload
	 * @return string[]
	 */
	private static function extractPaths($autoload): array
	{
		if ( ! is_array($autoload)) {
			return [];
		}

		$paths = [];
		foreach (['psr-4', 'psr-0'] as $key) {
			if ( ! isset($autoload[$key]) || ! is_array($autoload[$key])) {
				continue;
			}
			foreach ($autoload[$key] as $mappedPaths) {
				foreach ((array) $mappedPaths as $path) {
					self::addPath($paths, $path);
				}
			}
		}
		foreach (['classmap', 'files'] as $key) {
			if ( ! isset($autoload[$key]) || ! is_array($autoload[$key])) {
				continue;
			}
			foreach ($autoload[$key] as $path) {
				self::addPath($paths, $path);
			}
		}
		return $paths;
	}

	/**
	 * @param string[] $paths
	 * @param mixed    $path
	 */
	private static function addPath(array &$paths, $path): void
	{
		if ( ! is_string($path)) {
			return;
		}
		$path = str_replace('\\', '/', trim($path));
		$path = preg_replace('#^\./#', '', $path);
		$path = rtrim($path, '/');
		if ($path === '.' || $path === '') {
			$paths[''] = '';
			return;
		}
		$paths[$path] = $path;
	}
}
