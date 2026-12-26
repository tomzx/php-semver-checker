#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__.'/Changelog.php';

use PHPSemVerChecker\Release\Changelog;

$tag = $argv[1] ?? null;
if ($tag === null || $tag === '') {
	fwrite(STDERR, "Usage: php scripts/extract-release-notes.php <tag>\n");
	exit(1);
}

try {
	$changelog = file_get_contents(__DIR__.'/../CHANGELOG.md');
	if ($changelog === false) {
		throw new RuntimeException('Could not read CHANGELOG.md.');
	}
	$notes = Changelog::extractReleaseNotes($changelog, $tag);
	echo $notes, "\n";
} catch (Throwable $exception) {
	fwrite(STDERR, $exception->getMessage()."\n");
	exit(1);
}
