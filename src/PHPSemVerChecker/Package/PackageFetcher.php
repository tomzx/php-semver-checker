<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Package;

use InvalidArgumentException;
use JsonException;
use RuntimeException;
use ZipArchive;

class PackageFetcher
{
	/**
	 * Download and extract a specific package version into a directory.
	 */
	public function fetch(string $package, string $version, string $targetDirectory): void
	{
		if ( ! preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $package)) {
			throw new InvalidArgumentException(sprintf('Invalid package name: %s. Expected vendor/package.', $package));
		}
		if (trim($version) === '') {
			throw new InvalidArgumentException('Package version must not be empty.');
		}

		$distUrl = $this->findDistUrl($package, $version);
		$temporaryDirectory = sys_get_temp_dir().'/php-semver-checker-package-fetch-'.bin2hex(random_bytes(6));
		if ( ! mkdir($temporaryDirectory, 0777, true) && ! is_dir($temporaryDirectory)) {
			throw new RuntimeException(sprintf('Could not create temporary package directory %s.', $temporaryDirectory));
		}

		try {
			$archivePath = $temporaryDirectory.'/package.zip';
			$extractPath = $temporaryDirectory.'/extract';
			$this->downloadToFile($distUrl, $archivePath);
			if ( ! mkdir($extractPath, 0777, true) && ! is_dir($extractPath)) {
				throw new RuntimeException(sprintf('Could not create extraction directory %s.', $extractPath));
			}
			$this->extractArchive($archivePath, $extractPath);
			$rootPath = $this->findExtractedRoot($extractPath);
			$this->copyDirectory($rootPath, $targetDirectory);
		} finally {
			$this->removeDirectory($temporaryDirectory);
		}
	}

	/**
	 * @param string $package
	 * @param string $version
	 * @return string
	 */
	protected function findDistUrl(string $package, string $version): string
	{
		$metadata = $this->loadPackageMetadata($package);
		$normalizedVersion = $this->normalizeVersion($version);

		foreach ($metadata as $entry) {
			if ( ! is_array($entry)) {
				continue;
			}
			$entryVersion = isset($entry['version']) ? $this->normalizeVersion((string) $entry['version']) : null;
			if ($entryVersion !== $normalizedVersion) {
				continue;
			}
			$distUrl = $entry['dist']['url'] ?? null;
			if ( ! is_string($distUrl) || $distUrl === '') {
				throw new RuntimeException(sprintf('Package %s version %s has no distribution archive.', $package, $version));
			}
			return $distUrl;
		}

		throw new RuntimeException(sprintf('Could not find version %s for package %s on Packagist.', $version, $package));
	}

	/**
	 * @return array
	 */
	protected function loadPackageMetadata(string $package): array
	{
		$url = 'https://repo.packagist.org/p2/'.strtolower($package).'.json';
		$contents = $this->downloadString($url);
		try {
			$data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException $exception) {
			throw new RuntimeException(sprintf('Could not parse Packagist metadata for %s: %s', $package, $exception->getMessage()), 0, $exception);
		}
		if ( ! isset($data['packages'][$package]) || ! is_array($data['packages'][$package])) {
			$lowerPackage = strtolower($package);
			if ( ! isset($data['packages'][$lowerPackage]) || ! is_array($data['packages'][$lowerPackage])) {
				throw new RuntimeException(sprintf('Could not find package %s on Packagist.', $package));
			}
			return $data['packages'][$lowerPackage];
		}
		return $data['packages'][$package];
	}

	protected function downloadToFile(string $url, string $path): void
	{
		$contents = $this->downloadString($url);
		if (file_put_contents($path, $contents) === false) {
			throw new RuntimeException(sprintf('Could not write downloaded archive to %s.', $path));
		}
	}

	protected function downloadString(string $url): string
	{
		$context = stream_context_create([
			'http' => [
				'method'          => 'GET',
				'header'          => "User-Agent: php-semver-checker\r\n",
				'follow_location' => 1,
				'max_redirects'   => 10,
				'timeout'         => 60,
			],
		]);
		$contents = @file_get_contents($url, false, $context);
		if ($contents === false) {
			throw new RuntimeException(sprintf('Could not download %s.', $url));
		}
		return $contents;
	}

	private function normalizeVersion(string $version): string
	{
		return ltrim(strtolower(trim($version)), 'v');
	}

	private function extractArchive(string $archivePath, string $extractPath): void
	{
		if ( ! class_exists(ZipArchive::class)) {
			throw new RuntimeException('The zip extension is required to download package archives.');
		}
		$zip = new ZipArchive();
		if ($zip->open($archivePath) !== true) {
			throw new RuntimeException(sprintf('Could not open package archive %s.', $archivePath));
		}
		for ($index = 0; $index < $zip->numFiles; ++$index) {
			$name = (string) $zip->getNameIndex($index);
			$normalized = str_replace('\\', '/', $name);
			if (str_starts_with($normalized, '/') || preg_match('#(^|/)\.\.(/|$)#', $normalized) === 1) {
				$zip->close();
				throw new RuntimeException(sprintf('Refusing to extract unsafe archive path %s.', $name));
			}
		}
		if ( ! $zip->extractTo($extractPath)) {
			$zip->close();
			throw new RuntimeException(sprintf('Could not extract package archive %s.', $archivePath));
		}
		$zip->close();
	}

	private function findExtractedRoot(string $extractPath): string
	{
		$entries = array_values(array_filter(scandir($extractPath) ?: [], static fn (string $entry): bool => $entry !== '.' && $entry !== '..'));
		if (count($entries) === 1 && is_dir($extractPath.'/'.$entries[0])) {
			return $extractPath.'/'.$entries[0];
		}
		return $extractPath;
	}

	private function copyDirectory(string $source, string $target): void
	{
		if ( ! is_dir($target) && ! mkdir($target, 0777, true) && ! is_dir($target)) {
			throw new RuntimeException(sprintf('Could not create package directory %s.', $target));
		}
		foreach (scandir($source) ?: [] as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$sourcePath = $source.'/'.$entry;
			$targetPath = $target.'/'.$entry;
			if (is_dir($sourcePath) && ! is_link($sourcePath)) {
				$this->copyDirectory($sourcePath, $targetPath);
			} elseif ( ! copy($sourcePath, $targetPath)) {
				throw new RuntimeException(sprintf('Could not copy %s.', $sourcePath));
			}
		}
	}

	private function removeDirectory(string $directory): void
	{
		if ( ! is_dir($directory)) {
			return;
		}
		foreach (scandir($directory) ?: [] as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $directory.'/'.$entry;
			if (is_dir($path) && ! is_link($path)) {
				$this->removeDirectory($path);
			} else {
				@unlink($path);
			}
		}
		@rmdir($directory);
	}
}
