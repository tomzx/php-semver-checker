#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__.'/Changelog.php';
require __DIR__.'/Release.php';

use PHPSemVerChecker\Release\Changelog;
use PHPSemVerChecker\Release\Release;

const USAGE = <<<'USAGE'
Usage: php scripts/release.php <version> [--dry-run] [--no-push] [--skip-tests]

Creates a release commit with the versioned changelog entry, tags the release,
pushes the commit and tag (which triggers the GitHub release workflow), and bumps
the Composer dev-master branch alias.

Options:
  --dry-run     Validate and show what would be done without changing anything
  --no-push     Create the release commit, tag, and branch alias commit locally
  --skip-tests  Skip running the PHPUnit test suite before releasing
USAGE;

/**
 * @param string[] $command
 * @return array{code: int, stdout: string, stderr: string}
 */
function runCapture(array $command, bool $passthrough = false): array
{
	if ($passthrough) {
		$proc = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes);
		if ( ! is_resource($proc)) {
			throw new RuntimeException('Could not start: '.implode(' ', $command));
		}
		$code = proc_close($proc);
		return ['code' => $code, 'stdout' => '', 'stderr' => ''];
	}

	$proc = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
	if ( ! is_resource($proc)) {
		throw new RuntimeException('Could not start: '.implode(' ', $command));
	}
	fclose($pipes[0]);
	$stdout = stream_get_contents($pipes[1]);
	$stderr = stream_get_contents($pipes[2]);
	fclose($pipes[1]);
	fclose($pipes[2]);
	$code = proc_close($proc);

	return ['code' => $code, 'stdout' => $stdout ?: '', 'stderr' => $stderr ?: ''];
}

/**
 * @param string[] $command
 */
function mustRun(array $command, bool $passthrough = false): void
{
	$result = runCapture($command, $passthrough);
	if ($result['code'] !== 0) {
		$message = trim($result['stderr'] !== '' ? $result['stderr'] : $result['stdout']);
		throw new RuntimeException(sprintf('Command failed (%s): %s', implode(' ', $command), $message));
	}
}

/**
 * @param string[] $command
 */
function capture(array $command): string
{
	$result = runCapture($command);
	if ($result['code'] !== 0) {
		throw new RuntimeException(sprintf('Command failed (%s): %s', implode(' ', $command), trim($result['stderr'] ?: $result['stdout'])));
	}
	return $result['stdout'];
}

function repositoryBaseUrl(string $remote): string
{
	$remote = trim($remote);
	if (preg_match('~^(?:https?://github\.com/|git@github\.com:)([^/]+/[^/]+?)(?:\.git)?$~', $remote, $matches) === 1) {
		return 'https://github.com/'.$matches[1];
	}
	throw new RuntimeException(sprintf('Could not derive GitHub repository URL from remote: %s', $remote));
}

function writeFile(string $path, string $contents): void
{
	if (file_put_contents($path, $contents) === false) {
		throw new RuntimeException(sprintf('Could not write %s.', $path));
	}
}

$versionArgument = null;
$dryRun = false;
$noPush = false;
$skipTests = false;

foreach (array_slice($argv, 1) as $argument) {
	if ($argument === '--dry-run') {
		$dryRun = true;
	} elseif ($argument === '--no-push') {
		$noPush = true;
	} elseif ($argument === '--skip-tests') {
		$skipTests = true;
	} elseif ($argument === '--help' || $argument === '-h') {
		echo USAGE, "\n";
		exit(0);
	} elseif (str_starts_with($argument, '-')) {
		fwrite(STDERR, sprintf("Unknown option: %s\n\n%s\n", $argument, USAGE));
		exit(1);
	} elseif ($versionArgument === null) {
		$versionArgument = $argument;
	} else {
		fwrite(STDERR, sprintf("Unexpected argument: %s\n\n%s\n", $argument, USAGE));
		exit(1);
	}
}

if ($versionArgument === null) {
	fwrite(STDERR, USAGE."\n");
	exit(1);
}

try {
	chdir(dirname(__DIR__));

	$tag = Release::normalizeVersion($versionArgument);
	$version = ltrim($tag, 'v');

	if (trim(capture(['git', 'branch', '--show-current'])) !== 'master') {
		throw new RuntimeException('Releases must be prepared from the master branch.');
	}
	if (trim(capture(['git', 'status', '--porcelain'])) !== '') {
		throw new RuntimeException('The working tree must be clean before preparing a release.');
	}
	if ( ! is_file('vendor/bin/phpunit')) {
		throw new RuntimeException('vendor/bin/phpunit is missing. Install dependencies before releasing.');
	}
	if ( ! $skipTests) {
		mustRun([PHP_BINARY, 'vendor/bin/phpunit'], true);
	}

	$head = trim(capture(['git', 'rev-parse', 'HEAD']));
	$remoteHeadResult = runCapture(['git', 'rev-parse', '--verify', 'refs/remotes/origin/master']);
	if ($remoteHeadResult['code'] !== 0) {
		$remoteHead = trim(capture(['git', 'ls-remote', 'origin', 'refs/heads/master']));
		$remoteHead = $remoteHead === '' ? '' : explode("\t", $remoteHead)[0];
	} else {
		$remoteHead = trim($remoteHeadResult['stdout']);
	}
	if ($remoteHead !== $head) {
		throw new RuntimeException('Local master must match origin/master before preparing a release.');
	}

	$tags = array_filter(explode("\n", trim(capture(['git', 'tag', '--list', 'v*']))));
	$versionedTags = [];
	foreach ($tags as $existingTag) {
		if (preg_match('/^v(\d+\.\d+\.\d+)$/', $existingTag, $matches) === 1) {
			$versionedTags[$existingTag] = $matches[1];
		}
	}
	if ($versionedTags === []) {
		throw new RuntimeException('Could not find an existing release tag to compare against.');
	}
	uasort($versionedTags, static fn (string $a, string $b): int => version_compare($a, $b));
	$previousTag = array_key_last($versionedTags);

	if (isset($versionedTags[$tag]) || trim(capture(array_merge(['git', 'tag', '--list', $tag]))) !== '') {
		throw new RuntimeException(sprintf('Tag %s already exists.', $tag));
	}
	if (version_compare($version, $versionedTags[$previousTag]) <= 0) {
		throw new RuntimeException(sprintf('Version %s must be greater than the latest tag %s.', $version, $previousTag));
	}

	$compareBaseUrl = repositoryBaseUrl(capture(['git', 'remote', 'get-url', 'origin']));
	$changelog = file_get_contents('CHANGELOG.md');
	if ($changelog === false) {
		throw new RuntimeException('Could not read CHANGELOG.md.');
	}
	$newChangelog = Changelog::prepareRelease($changelog, $tag, $previousTag, date('Y-m-d'), $compareBaseUrl);

	$composerJson = file_get_contents('composer.json');
	if ($composerJson === false) {
		throw new RuntimeException('Could not read composer.json.');
	}
	$currentAlias = Release::currentBranchAlias($composerJson);
	$nextAlias = Release::nextBranchAlias($tag, $currentAlias);
	$newComposerJson = $nextAlias === $currentAlias ? $composerJson : Release::updateComposerBranchAlias($composerJson, $nextAlias);
	$newComposerLock = null;
	if ($nextAlias !== $currentAlias) {
		$composerLock = file_get_contents('composer.lock');
		if ($composerLock === false) {
			throw new RuntimeException('Could not read composer.lock.');
		}
		$newComposerLock = Release::updateLockContentHash($composerLock, $newComposerJson);
	}

	$releaseNotes = Changelog::extractReleaseNotes($newChangelog, $tag);
	echo sprintf("Release %s (previous tag: %s)\n", $tag, $previousTag);
	echo sprintf("Branch alias: %s -> %s\n", $currentAlias, $nextAlias);
	if ($dryRun) {
		echo "Would commit CHANGELOG.md with:\n";
		echo $releaseNotes, "\n";
		echo sprintf("Would create annotated tag %s%s.\n", $tag, $noPush ? ' locally' : ' and push it');
		if ($nextAlias !== $currentAlias) {
			echo sprintf("Would commit the composer branch alias bump to %s%s.\n", $nextAlias, $noPush ? ' locally' : ' and push it');
		}
		exit(0);
	}

	writeFile('CHANGELOG.md', $newChangelog);
	mustRun(['git', 'add', 'CHANGELOG.md']);
	mustRun(['git', 'commit', '-m', 'Changelog for '.$tag]);
	mustRun(['git', 'tag', '-a', $tag, '-m', 'Release '.$tag]);

	if ( ! $noPush) {
		echo "Pushing release commit and tag...\n";
		mustRun(['git', 'push', 'origin', 'master'], true);
		mustRun(['git', 'push', 'origin', $tag], true);
	}

	if ($nextAlias !== $currentAlias) {
		writeFile('composer.json', $newComposerJson);
		writeFile('composer.lock', $newComposerLock);
		mustRun(['git', 'add', 'composer.json', 'composer.lock']);
		mustRun(['git', 'commit', '-m', 'Bump composer branch-alias to '.$nextAlias]);
		if ( ! $noPush) {
			echo "Pushing branch alias commit...\n";
			mustRun(['git', 'push', 'origin', 'master'], true);
		}
	}

	echo sprintf("Released %s.\n", $tag);
} catch (Throwable $exception) {
	fwrite(STDERR, 'Release failed: '.$exception->getMessage()."\n");
	exit(1);
}
