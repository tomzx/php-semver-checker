<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Release;

use RuntimeException;

final class Release
{
	public static function normalizeVersion(string $input): string
	{
		$version = ltrim(trim($input), 'v');
		if ( ! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
			throw new RuntimeException('Version must use the X.Y.Z format.');
		}
		return 'v'.$version;
	}

	public static function currentBranchAlias(string $composerJson): string
	{
		if ( ! preg_match('/"dev-master"\s*:\s*"([^"]+)"/', $composerJson, $matches)) {
			throw new RuntimeException('Could not find extra.branch-alias.dev-master in composer.json.');
		}
		return $matches[1];
	}

	public static function nextBranchAlias(string $tag, string $currentAlias): string
	{
		$version = ltrim($tag, 'v');
		if ( ! preg_match('/^(\d+)\.(\d+)\.\d+$/', $version, $release)) {
			throw new RuntimeException('Version must use the X.Y.Z format.');
		}
		if ( ! preg_match('/^(\d+)\.(\d+)-dev$/', $currentAlias, $current)) {
			throw new RuntimeException(sprintf('Unexpected branch alias format: %s.', $currentAlias));
		}

		$releaseMajor = (int) $release[1];
		$releaseMinor = (int) $release[2];
		$currentMajor = (int) $current[1];
		$currentMinor = (int) $current[2];

		if ($currentMajor > $releaseMajor || ($currentMajor === $releaseMajor && $currentMinor > $releaseMinor)) {
			return $currentAlias;
		}

		return sprintf('%d.%d-dev', $releaseMajor, $releaseMinor + 1);
	}

	public static function updateComposerBranchAlias(string $composerJson, string $alias): string
	{
		$count = 0;
		$updated = preg_replace_callback(
			'/("dev-master"\s*:\s*")[^"]+(")/',
			static fn (array $matches): string => $matches[1].$alias.$matches[2],
			$composerJson,
			1,
			$count
		);
		if ($updated === null || $count !== 1) {
			throw new RuntimeException('Could not update extra.branch-alias.dev-master in composer.json.');
		}
		return $updated;
	}

	public static function composerContentHash(string $composerJson): string
	{
		$content = json_decode($composerJson, true, 512, JSON_THROW_ON_ERROR);
		$relevantKeys = [
			'name',
			'version',
			'require',
			'require-dev',
			'conflict',
			'replace',
			'provide',
			'minimum-stability',
			'prefer-stable',
			'repositories',
			'extra',
		];
		$relevantContent = [];
		foreach (array_intersect($relevantKeys, array_keys($content)) as $key) {
			$relevantContent[$key] = $content[$key];
		}
		if (isset($content['config']['platform'])) {
			$relevantContent['config']['platform'] = $content['config']['platform'];
		}
		ksort($relevantContent);

		return md5(json_encode($relevantContent, JSON_THROW_ON_ERROR));
	}

	public static function updateLockContentHash(string $lock, string $composerJson): string
	{
		$hash = self::composerContentHash($composerJson);
		$count = 0;
		$updated = preg_replace(
			'/("content-hash"\s*:\s*")[0-9a-f]{32}(")/',
			'${1}'.$hash.'${2}',
			$lock,
			1,
			$count
		);
		if ($updated === null || $count !== 1) {
			throw new RuntimeException('Could not update content-hash in composer.lock.');
		}
		return $updated;
	}
}
