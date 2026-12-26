<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Console\Command;

use PHPSemVerChecker\Reporter\HtmlReporter;
use PHPSemVerChecker\Reporter\JsonReporter;
use PHPSemVerChecker\Reporter\MarkdownReporter;
use PHPSemVerChecker\Reporter\Reporter;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\SemanticVersioning\Level;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;

abstract class ReportCommand extends BaseCommand
{
	/**
	 * @return \Symfony\Component\Console\Input\InputOption[]
	 */
	protected function getReportInputOptions(): array
	{
		return [
			new InputOption('full-path', null, InputOption::VALUE_NONE, 'Display the full path to the file instead of the relative path'),
			new InputOption('levels', null, InputOption::VALUE_REQUIRED, 'Comma-separated levels to display (major, minor, patch)'),
			new InputOption('config', null, InputOption::VALUE_REQUIRED, 'A configuration file to configure php-semver-checker'),
			new InputOption('to-json', null, InputOption::VALUE_REQUIRED, 'Output the result to a JSON file'),
			new InputOption('to-file', null, InputOption::VALUE_REQUIRED, 'Output the result to a text file'),
			new InputOption('to-html', null, InputOption::VALUE_REQUIRED, 'Output the result to an HTML report folder'),
			new InputOption('to-markdown', null, InputOption::VALUE_REQUIRED, 'Output the result to a Markdown file'),
		];
	}

	protected function outputReport(Report $report, OutputInterface $output): void
	{
		$levels = $this->parseLevels($this->config->get('levels'));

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

		$toMarkdown = $this->config->get('to-markdown');
		if ($toMarkdown) {
			$markdownReporter = new MarkdownReporter($report, $toMarkdown);
			$markdownReporter->setFullPath((bool)$this->config->get('full-path'));
			$markdownReporter->setLevels($levels);
			$markdownReporter->output();
		}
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
