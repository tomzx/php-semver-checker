<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Console\Command;

use PHPSemVerChecker\Analyzer\Analyzer;
use PHPSemVerChecker\Configuration\ComposerAutoload;
use PHPSemVerChecker\Finder\Finder;
use PHPSemVerChecker\Package\PackageFetcher;
use PHPSemVerChecker\Scanner\Scanner;
use RuntimeException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ComparePackageCommand extends ReportCommand
{
	/**
	 * @var \PHPSemVerChecker\Package\PackageFetcher|null
	 */
	private $packageFetcher;

	public function __construct(?PackageFetcher $packageFetcher = null)
	{
		parent::__construct();
		$this->packageFetcher = $packageFetcher;
	}

	protected function configure()
	{
		$this
			->setName('compare-package')
			->setAliases(['package'])
			->setDescription('Download two versions of a Packagist package and compare their public API')
			->setDefinition(array_merge([
				new InputArgument('package', InputArgument::REQUIRED, 'The Packagist package identifier (vendor/package)'),
				new InputArgument('version-before', InputArgument::REQUIRED, 'The older package version'),
				new InputArgument('version-after', InputArgument::REQUIRED, 'The newer package version'),
			], $this->getReportInputOptions()));
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$package = (string) $input->getArgument('package');
		$versionBefore = (string) $input->getArgument('version-before');
		$versionAfter = (string) $input->getArgument('version-after');

		$temporaryDirectory = sys_get_temp_dir().'/php-semver-checker-package-compare-'.bin2hex(random_bytes(6));
		$beforeDirectory = $temporaryDirectory.'/before';
		$afterDirectory = $temporaryDirectory.'/after';
		if ( ! mkdir($beforeDirectory, 0777, true) || ! mkdir($afterDirectory, 0777, true)) {
			throw new RuntimeException(sprintf('Could not create temporary package directories in %s.', $temporaryDirectory));
		}

		try {
			$fetcher = $this->createPackageFetcher();
			$output->writeln(sprintf('Fetching %s %s and %s...', $package, $versionBefore, $versionAfter));
			$fetcher->fetch($package, $versionBefore, $beforeDirectory);
			$fetcher->fetch($package, $versionAfter, $afterDirectory);

			$scannerBefore = new Scanner();
			$scannerAfter = new Scanner();
			$skippedFiles = [];
			foreach ($this->findPackageFiles($beforeDirectory) as $file) {
				try {
					$scannerBefore->scan($file);
				} catch (RuntimeException $exception) {
					$skippedFiles[$file] = $exception->getMessage();
				}
			}
			foreach ($this->findPackageFiles($afterDirectory) as $file) {
				try {
					$scannerAfter->scan($file);
				} catch (RuntimeException $exception) {
					$skippedFiles[$file] = $exception->getMessage();
				}
			}

			if ($skippedFiles !== []) {
				$output->writeln('');
				$output->writeln('<comment>Some files could not be parsed and were skipped:</comment>');
				foreach ($skippedFiles as $message) {
					$output->writeln(sprintf(' - %s', $message));
				}
			}

			$analyzer = new Analyzer();
			$report = $analyzer->analyze($scannerBefore->getRegistry(), $scannerAfter->getRegistry());
			$this->outputReport($report, $output);
		} finally {
			$this->removeDirectory($temporaryDirectory);
		}

		return 0;
	}

	protected function createPackageFetcher(): PackageFetcher
	{
		return $this->packageFetcher ?: new PackageFetcher();
	}

	/**
	 * @return string[]
	 */
	private function findPackageFiles(string $directory): array
	{
		$finder = new Finder();
		$includes = null;
		$excludes = null;
		$composerPath = $directory.'/composer.json';
		if (is_file($composerPath)) {
			$autoload = ComposerAutoload::fromFile($composerPath);
			if ( ! $autoload->includesRoot() && $autoload->getIncludePaths() !== []) {
				$includes = implode(',', $autoload->getIncludePaths());
			}
			if ($autoload->getExcludePaths() !== []) {
				$excludes = implode(',', $autoload->getExcludePaths());
			}
		}
		return $finder->findFromString($directory, $includes, $excludes);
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
