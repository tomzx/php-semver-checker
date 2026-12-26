<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Reporter;

use PHPSemVerChecker\Operation\Operation;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Wrapper\Filesystem;
use RuntimeException;

class MarkdownReporter
{
	/**
	 * @var \PHPSemVerChecker\Report\Report
	 */
	protected $report;
	/**
	 * @var string
	 */
	protected $path;
	/**
	 * @var \PHPSemVerChecker\Wrapper\Filesystem
	 */
	protected $filesystem;
	/**
	 * @var string
	 */
	protected $cwd;
	/**
	 * @var bool
	 */
	protected $fullPath = false;
	/**
	 * @var int[]
	 */
	protected $levels;

	/**
	 * @param \PHPSemVerChecker\Report\Report      $report
	 * @param string                               $path
	 * @param \PHPSemVerChecker\Wrapper\Filesystem $filesystem
	 */
	public function __construct(Report $report, string $path, ?Filesystem $filesystem = null)
	{
		$this->report = $report;
		$this->path = $path;
		$this->filesystem = $filesystem ?: new Filesystem();
		$this->cwd = getcwd();
		$this->levels = Level::asList('desc');
	}

	/**
	 * @param bool $fullPath
	 * @return $this
	 */
	public function setFullPath(bool $fullPath): MarkdownReporter
	{
		$this->fullPath = $fullPath;

		return $this;
	}

	/**
	 * @param int[] $levels
	 * @return $this
	 */
	public function setLevels(array $levels): MarkdownReporter
	{
		$this->levels = $levels;

		return $this;
	}

	/**
	 * @return string
	 */
	public function getOutput(): string
	{
		$suggestedLevel = Level::toString($this->report->getSuggestedLevel());
		$markdown = "# PHP Semantic Versioning Checker\n\n";
		$markdown .= 'Suggested semantic versioning change: **'.$suggestedLevel."**\n";

		$contexts = [
			'class',
			'enum',
			'function',
			'interface',
			'trait',
		];
		foreach ($contexts as $context) {
			if ( ! $this->report->hasDifferences($context, $this->levels)) {
				continue;
			}
			$contextLevel = Level::toString($this->report->getLevelForContextWithinLevels($context, $this->levels));
			$markdown .= sprintf("\n## %s (%s)\n\n", ucfirst($context), $contextLevel);
			$markdown .= "| Level | Location | Target | Reason | Code |\n";
			$markdown .= "| --- | --- | --- | --- | --- |\n";
			foreach ($this->levels as $level) {
				$reportForLevel = $this->report[$context][$level];
				/** @var \PHPSemVerChecker\Operation\Operation $operation */
				foreach ($reportForLevel as $operation) {
					$markdown .= sprintf(
						"| %s | %s | %s | %s | %s |\n",
						$this->escape(Level::toString($level)),
						$this->escape($this->getLocation($operation)),
						$this->escape($operation->getTarget()),
						$this->escape($operation->getReason()),
						$this->escape($operation->getCode())
					);
				}
			}
		}

		return $markdown;
	}

	public function output(): void
	{
		if ($this->filesystem->write($this->path, $this->getOutput()) === false) {
			throw new RuntimeException(sprintf('Could not write Markdown report to %s.', $this->path));
		}
	}

	/**
	 * @param \PHPSemVerChecker\Operation\Operation $operation
	 * @return string
	 */
	protected function getLocation(Operation $operation): string
	{
		if ($this->fullPath) {
			$location = $operation->getLocation();
		} else {
			$location = str_replace($this->cwd . DIRECTORY_SEPARATOR, '', $operation->getLocation());
		}
		return $location . ':' . $operation->getLine();
	}

	protected function escape(string $value): string
	{
		return str_replace(["\\", '|', "\r\n", "\r", "\n"], ['\\\\', '\\|', ' ', ' ', ' '], $value);
	}
}
