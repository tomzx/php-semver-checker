<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Console\Command;

use PHPSemVerChecker\Analyzer\Analyzer;
use PHPSemVerChecker\Configuration\ComposerAutoload;
use PHPSemVerChecker\Filter\SourceFilter;
use PHPSemVerChecker\Finder\Finder;
use PHPSemVerChecker\Reporter\HtmlReporter;
use PHPSemVerChecker\Reporter\JsonReporter;
use PHPSemVerChecker\Reporter\Reporter;
use PHPSemVerChecker\Scanner\ProgressScanner;
use PHPSemVerChecker\Scanner\Scanner;
use PHPSemVerChecker\SemanticVersioning\Level;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;

class CompareCommand extends BaseCommand
{
	/**
	 * @return void
	 */
	protected function configure()
	{
		$this
			->setName('compare')
			->setDescription('Compare a set of files to determine what semantic versioning change needs to be done')
			->setDefinition([
				new InputArgument('source-before', InputArgument::REQUIRED, 'A base directory to check (ex my-test)'),
				new InputArgument('source-after', InputArgument::REQUIRED, 'A base directory to check against (ex my-test)'),
				new InputOption('include-before', null, InputOption::VALUE_REQUIRED, 'List of paths to include <info>(comma separated)</info>'),
				new InputOption('include-after', null, InputOption::VALUE_REQUIRED, 'List of paths to include <info>(comma separated)</info>'),
				new InputOption('exclude-before', null, InputOption::VALUE_REQUIRED, 'List of paths to exclude <info>(comma separated)</info>'),
				new InputOption('exclude-after', null, InputOption::VALUE_REQUIRED, 'List of paths to exclude <info>(comma separated)</info>'),
				new InputOption('full-path', null, InputOption::VALUE_NONE, 'Display the full path to the file instead of the relative path'),
				new InputOption('levels', null, InputOption::VALUE_REQUIRED, 'Comma-separated levels to display (major, minor, patch)'),
				new InputOption('composer', null, InputOption::VALUE_OPTIONAL, 'Infer include/exclude paths from composer.json (auto-detect in source folders when no path is given)', false),
				new InputOption('config', null, InputOption::VALUE_REQUIRED, 'A configuration file to configure php-semver-checker'),
				new InputOption('to-json', null, InputOption::VALUE_REQUIRED, 'Output the result to a JSON file'),
				new InputOption('to-file', null, InputOption::VALUE_REQUIRED, 'Output the result to a text file'),
				new InputOption('to-html', null, InputOption::VALUE_REQUIRED, 'Output the result to an HTML report folder')
			]);
	}

	/**
	 * @param \Symfony\Component\Console\Input\InputInterface   $input
	 * @param \Symfony\Component\Console\Output\OutputInterface $output
	 */
	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$startTime = microtime(true);

		$finder = new Finder();
		$scannerBefore = new Scanner();
		$scannerAfter = new Scanner();

		$sourceBefore = $this->config->get('source-before');
		$includeBefore = $this->config->get('include-before');
		$excludeBefore = $this->config->get('exclude-before');

		$sourceAfter = $this->config->get('source-after');
		$includeAfter = $this->config->get('include-after');
		$excludeAfter = $this->config->get('exclude-after');

		$this->applyComposerConfiguration($input, $sourceBefore, $sourceAfter, $includeBefore, $includeAfter, $excludeBefore, $excludeAfter);

		$sourceBefore = $finder->findFromString($sourceBefore, $includeBefore, $excludeBefore);
		$sourceAfter = $finder->findFromString($sourceAfter, $includeAfter, $excludeAfter);

		$sourceFilter = new SourceFilter();
		$identicalCount = $sourceFilter->countIdentical($sourceBefore, $sourceAfter);

		$progress = new ProgressScanner($output);
		$progress->addJob($this->config->get('source-before'), $sourceBefore, $scannerBefore);
		$progress->addJob($this->config->get('source-after'), $sourceAfter, $scannerAfter);
		$progress->runJobs();

		$registryBefore = $scannerBefore->getRegistry();
		$registryAfter = $scannerAfter->getRegistry();

		$levels = $this->parseLevels($this->config->get('levels'));

		$analyzer = new Analyzer();
		$report = $analyzer->analyze($registryBefore, $registryAfter);

		$skippedFiles = $progress->getSkippedFiles();
		if ($skippedFiles !== []) {
			$output->writeln('');
			$output->writeln('<comment>Some files could not be parsed and were skipped:</comment>');
			foreach ($skippedFiles as $filePath => $message) {
				$output->writeln(sprintf(' - %s', $message));
			}
		}

		$reporter = new Reporter($report);
		$reporter->setFullPath((bool)$this->config->get('full-path'));
		$reporter->setLevels($levels);
		$reporter->output($output);

		$toFile = $this->config->get('to-file');
		if ($toFile) {
			$handle = @fopen($toFile, 'w');
			if ($handle === false) {
				throw new RuntimeException(sprintf('Could not open %s for writing.', $toFile));
			}
			try {
				$fileOutput = new StreamOutput($handle, OutputInterface::VERBOSITY_NORMAL, false);
				$reporter->output($fileOutput);
			} finally {
				fclose($handle);
			}
		}

		$toJson = $this->config->get('to-json');
		if ($toJson) {
			$jsonReporter = new JsonReporter($report, $toJson);
			$jsonReporter->setLevels($levels);
			$jsonReporter->output();
		}

		$toHtml = $this->config->get('to-html');
		if ($toHtml) {
			$htmlReporter = new HtmlReporter($report, $toHtml);
			$htmlReporter->setFullPath((bool)$this->config->get('full-path'));
			$htmlReporter->setLevels($levels);
			$htmlReporter->output();
		}

		$duration = microtime(true) - $startTime;
		$output->writeln('');
		$output->writeln('[Scanned files] Before: ' . count($sourceBefore) . ', After: ' . count($sourceAfter) . ', Identical: ' . $identicalCount);
		$output->writeln('Time: ' . round($duration, 3) . ' seconds, Memory: ' . round(memory_get_peak_usage() / 1024 / 1024, 3) . ' MB');

		return 0;
	}

	/**
	 * @param \Symfony\Component\Console\Input\InputInterface $input
	 * @param string|null $sourceBefore
	 * @param string|null $sourceAfter
	 * @param string|null $includeBefore
	 * @param string|null $includeAfter
	 * @param string|null $excludeBefore
	 * @param string|null $excludeAfter
	 * @return void
	 */
	protected function applyComposerConfiguration(InputInterface $input, ?string $sourceBefore, ?string $sourceAfter, ?string &$includeBefore, ?string &$includeAfter, ?string &$excludeBefore, ?string &$excludeAfter): void
	{
		$composerRequested = false;
		$composerOption = null;
		if (method_exists($input, 'hasParameterOption') && $input->hasParameterOption('--composer', true)) {
			$composerRequested = true;
			$composerOption = $input->getOption('composer');
		} else {
			$configuredComposer = $this->config->get('composer');
			if ($configuredComposer !== null && $configuredComposer !== false) {
				$composerRequested = true;
				$composerOption = $configuredComposer;
			}
		}
		if ( ! $composerRequested) {
			return;
		}

		$autoloadBefore = null;
		$autoloadAfter = null;
		if (is_string($composerOption) && trim($composerOption) !== '') {
			$autoload = ComposerAutoload::fromFile($composerOption);
			$autoloadBefore = $autoload;
			$autoloadAfter = $autoload;
		} elseif ($composerOption === null || $composerOption === true || $composerOption === '') {
			$beforeComposer = rtrim((string) $sourceBefore, '/\\').DIRECTORY_SEPARATOR.'composer.json';
			$afterComposer = rtrim((string) $sourceAfter, '/\\').DIRECTORY_SEPARATOR.'composer.json';
			if (is_file($beforeComposer)) {
				$autoloadBefore = ComposerAutoload::fromFile($beforeComposer);
			}
			if (is_file($afterComposer)) {
				$autoloadAfter = ComposerAutoload::fromFile($afterComposer);
			}
			if ($autoloadBefore === null) {
				$autoloadBefore = $autoloadAfter;
			}
			if ($autoloadAfter === null) {
				$autoloadAfter = $autoloadBefore;
			}
			if ($autoloadBefore === null || $autoloadAfter === null) {
				throw new RuntimeException('Could not find composer.json in source-before or source-after.');
			}
		} else {
			throw new InvalidArgumentException('The composer option must be a path to a composer.json file or be passed without a value.');
		}

		if ($includeBefore === null || $includeBefore === '') {
			$includeBefore = $this->includePathsFromComposer($autoloadBefore);
		}
		if ($includeAfter === null || $includeAfter === '') {
			$includeAfter = $this->includePathsFromComposer($autoloadAfter);
		}
		if ($excludeBefore === null || $excludeBefore === '') {
			$excludeBefore = $this->excludePathsFromComposer($autoloadBefore);
		}
		if ($excludeAfter === null || $excludeAfter === '') {
			$excludeAfter = $this->excludePathsFromComposer($autoloadAfter);
		}
	}

	protected function includePathsFromComposer(ComposerAutoload $autoload): ?string
	{
		if ($autoload->includesRoot()) {
			return null;
		}
		$paths = $autoload->getIncludePaths();
		return $paths === [] ? null : implode(',', $paths);
	}

	protected function excludePathsFromComposer(ComposerAutoload $autoload): ?string
	{
		$paths = $autoload->getExcludePaths();
		return $paths === [] ? null : implode(',', $paths);
	}

	/**
	 * @param mixed $value
	 * @return int[]
	 */
	protected function parseLevels($value): array
	{
		if ($value === null || $value === '' || $value === []) {
			return Level::asList('desc');
		}

		if (is_string($value)) {
			$names = preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
		} elseif (is_array($value)) {
			$names = $value;
		} else {
			throw new InvalidArgumentException('The levels option must be a comma-separated list of level names.');
		}

		$levels = [];
		foreach ($names as $name) {
			$normalized = strtoupper(trim((string)$name));
			if ( ! in_array($normalized, ['MAJOR', 'MINOR', 'PATCH'], true)) {
				throw new InvalidArgumentException(sprintf('Unknown level "%s". Allowed levels are major, minor, and patch.', $name));
			}
			$level = Level::fromString($normalized);
			if ( ! in_array($level, $levels, true)) {
				$levels[] = $level;
			}
		}

		if ($levels === []) {
			throw new InvalidArgumentException('At least one level must be provided.');
		}

		return $levels;
	}
}
