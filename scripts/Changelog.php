<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Release;

use RuntimeException;

final class Changelog
{
	private const UNRELEASED_HEADING = '## <a name="unreleased"></a>Unreleased';

	public static function extractReleaseNotes(string $changelog, string $tag): string
	{
		$lines = self::lines($changelog);
		$start = self::findSectionStart($lines, $tag);
		if ($start === null) {
			throw new RuntimeException(sprintf('Could not find changelog section for %s.', $tag));
		}

		$end = self::findNextHeading($lines, $start + 1);
		$section = array_slice($lines, $start + 1, $end - $start - 1);
		$section = array_values(array_filter(
			$section,
			static fn (string $line): bool => ! str_starts_with($line, '[Full Changelog](')
		));
		$notes = trim(implode("\n", $section));
		if ($notes === '') {
			throw new RuntimeException(sprintf('Changelog section for %s is empty.', $tag));
		}

		return $notes;
	}

	public static function prepareRelease(string $changelog, string $tag, string $previousTag, string $date, string $compareBaseUrl): string
	{
		$lines = self::lines($changelog);
		$unreleasedIndex = array_search(self::UNRELEASED_HEADING, $lines, true);
		if ($unreleasedIndex === false) {
			throw new RuntimeException('Could not find the Unreleased changelog section.');
		}

		$nextHeading = self::findNextHeading($lines, $unreleasedIndex + 1);
		$body = trim(implode("\n", array_slice($lines, $unreleasedIndex + 1, $nextHeading - $unreleasedIndex - 1)));
		if ($body === '') {
			throw new RuntimeException('The Unreleased changelog section is empty.');
		}

		$newSection = [
			sprintf('## <a name="%s"></a>%s (%s)', $tag, $tag, $date),
			sprintf('[Full Changelog](%s/compare/%s...%s)', rtrim($compareBaseUrl, '/'), $previousTag, $tag),
			...explode("\n", $body),
		];

		$result = array_merge(
			array_slice($lines, 0, $unreleasedIndex + 1),
			[''],
			$newSection,
			[''],
			array_slice($lines, $nextHeading)
		);

		return implode("\n", $result)."\n";
	}

	/**
	 * @return string[]
	 */
	private static function lines(string $changelog): array
	{
		$changelog = str_replace(["\r\n", "\r"], "\n", $changelog);
		$lines = explode("\n", $changelog);
		if (end($lines) === '') {
			array_pop($lines);
		}
		return $lines;
	}

	/**
	 * @param string[] $lines
	 */
	private static function findSectionStart(array $lines, string $tag): ?int
	{
		$quotedTag = preg_quote($tag, '/');
		foreach ($lines as $index => $line) {
			if ( ! str_starts_with($line, '## ')) {
				continue;
			}
			if (str_contains($line, 'name="'.$tag.'"') || preg_match('/^##\s+'.$quotedTag.'\s+\(/', $line) === 1) {
				return $index;
			}
		}
		return null;
	}

	/**
	 * @param string[] $lines
	 */
	private static function findNextHeading(array $lines, int $start): int
	{
		$count = count($lines);
		for ($index = $start; $index < $count; ++$index) {
			if (str_starts_with($lines[$index], '## ')) {
				return $index;
			}
		}
		return $count;
	}
}
