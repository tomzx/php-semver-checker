<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Reporter;

use PHPSemVerChecker\Operation\Operation;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Wrapper\Filesystem;
use RuntimeException;

class HtmlReporter
{
	/**
	 * @var \PHPSemVerChecker\Report\Report
	 */
	protected $report;
	/**
	 * @var string
	 */
	protected $directory;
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
	 * @param string                               $directory
	 * @param \PHPSemVerChecker\Wrapper\Filesystem $filesystem
	 */
	public function __construct(Report $report, string $directory, ?Filesystem $filesystem = null)
	{
		$this->report = $report;
		$this->directory = rtrim($directory, DIRECTORY_SEPARATOR);
		$this->filesystem = $filesystem ?: new Filesystem();
		$this->cwd = getcwd();
		$this->levels = Level::asList('desc');
	}

	/**
	 * @param bool $fullPath
	 * @return $this
	 */
	public function setFullPath(bool $fullPath): HtmlReporter
	{
		$this->fullPath = $fullPath;

		return $this;
	}

	/**
	 * @param int[] $levels
	 * @return $this
	 */
	public function setLevels(array $levels): HtmlReporter
	{
		$this->levels = $levels;

		return $this;
	}

	public function output(): void
	{
		if ( ! is_dir($this->directory) && ! mkdir($this->directory, 0777, true) && ! is_dir($this->directory)) {
			throw new RuntimeException(sprintf('Could not create HTML report directory %s.', $this->directory));
		}

		if ($this->filesystem->write($this->directory.DIRECTORY_SEPARATOR.'style.css', $this->renderStyle()) === false) {
			throw new RuntimeException(sprintf('Could not write HTML report stylesheet in %s.', $this->directory));
		}
		if ($this->filesystem->write($this->directory.DIRECTORY_SEPARATOR.'index.html', $this->renderHtml()) === false) {
			throw new RuntimeException(sprintf('Could not write HTML report in %s.', $this->directory));
		}
	}

	protected function renderHtml(): string
	{
		$suggestedLevel = Level::toString($this->report->getSuggestedLevel());
		$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHP Semantic Versioning Checker Report</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<h1>PHP Semantic Versioning Checker</h1>
<p class="suggested">Suggested semantic versioning change: <strong>{$suggestedLevel}</strong></p>

HTML;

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
			$html .= sprintf("<section class=\"context\">\n<h2>%s (%s)</h2>\n", $this->escape(ucfirst($context)), $this->escape($contextLevel));
			$html .= $this->renderTable($context);
			$html .= "</section>\n";
		}

		$html .= <<<HTML
</main>
</body>
</html>

HTML;
		return $html;
	}

	protected function renderTable(string $context): string
	{
		$html = "<div class=\"table-wrapper\">\n<table>\n<thead><tr><th>Level</th><th>Location</th><th>Target</th><th>Reason</th><th>Code</th></tr></thead>\n<tbody>\n";
		foreach ($this->levels as $level) {
			$reportForLevel = $this->report[$context][$level];
			/** @var \PHPSemVerChecker\Operation\Operation $operation */
			foreach ($reportForLevel as $operation) {
				$levelName = Level::toString($level);
				$html .= sprintf(
					"<tr class=\"level-%s\"><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>\n",
					strtolower($levelName),
					$this->escape($levelName),
					$this->escape($this->getLocation($operation)),
					$this->escape($operation->getTarget()),
					$this->escape($operation->getReason()),
					$this->escape($operation->getCode())
				);
			}
		}
		$html .= "</tbody>\n</table>\n</div>\n";
		return $html;
	}

	protected function renderStyle(): string
	{
		return <<<'CSS'
body {
	margin: 0;
	padding: 2rem;
	font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
	color: #1f2933;
	background: #f8fafc;
}

main {
	max-width: 1200px;
	margin: 0 auto;
}

h1 {
	margin-top: 0;
}

.suggested {
	font-size: 1.125rem;
}

.context {
	margin-top: 2rem;
	background: #ffffff;
	border: 1px solid #d9e2ec;
	border-radius: 0.5rem;
	padding: 1rem;
}

.table-wrapper {
	overflow-x: auto;
}

table {
	width: 100%;
	border-collapse: collapse;
	font-size: 0.9rem;
}

th,
td {
	padding: 0.5rem 0.75rem;
	text-align: left;
	border-bottom: 1px solid #e4e7eb;
}

th {
	background: #f0f4f8;
}

tr.level-major td:first-child {
	color: #b42318;
	font-weight: 600;
}

tr.level-minor td:first-child {
	color: #b54708;
	font-weight: 600;
}

tr.level-patch td:first-child {
	color: #027a48;
	font-weight: 600;
}
CSS;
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
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}
