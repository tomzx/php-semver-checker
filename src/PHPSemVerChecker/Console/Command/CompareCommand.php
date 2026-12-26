<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Console\Command;

use PHPSemVerChecker\Analyzer\Analyzer;
use PHPSemVerChecker\Configuration\ComposerAutoload;
use PHPSemVerChecker\Filter\SourceFilter;
use PHPSemVerChecker\Finder\Finder;
use PHPSemVerChecker\Scanner\ProgressScanner;
use PHPSemVerChecker\Scanner\Scanner;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class CompareCommand extends ReportCommand
{
	/**
	 * @return void
	 */
	protected function configure()
	{
		$this
			->setName('compare')
			->setDescription('Compare a set of files to determine what semantic versioning change needs to be done')
			->setDefinition(array_merge([
				new InputArgument('source-before', InputArgument::REQUIRED, 'A base directory to check (ex my-test)'),
				new InputArgument('source-after', InputArgument::REQUIRED, 'A base directory to check against (ex my-test)'),
				new InputOption('include-before', null, InputOption::VALUE_REQUIRED, 'List of paths to include <info>(comma separated)</info>'),
				new InputOption('include-after', null, InputOption::VALUE_REQUIRED, 'List of paths to include <info>(comma separated)</info>'),
				new InputOption('exclude-before', null, InputOption::VALUE_REQUIRED, 'List of paths to exclude <info>(comma separated)</info>'),
				new InputOption('exclude-after', null, InputOption::VALUE_REQUIRED, 'List of paths to exclude <info>(comma separated)</info>'),
				new InputOption('composer', null, InputOption::VALUE_OPTIONAL, 'Infer include/exclude paths from composer.json (auto-detect in source folders when no path is given)', false),
			], $this->getReportInputOptions()));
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

		$this->outputReport($report, $output);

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
}
