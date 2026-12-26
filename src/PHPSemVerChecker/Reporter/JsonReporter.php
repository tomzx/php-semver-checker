<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Reporter;

use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Wrapper\Filesystem;

class JsonReporter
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
		$this->levels = Level::asList('desc');
	}

	/**
	 * @param int[] $levels
	 * @return $this
	 */
	public function setLevels(array $levels): JsonReporter
	{
		$this->levels = $levels;

		return $this;
	}

	/**
	 * @return array
	 */
	public function getOutput(): array
	{
		$output = [];
		$output['level'] = Level::toString($this->report->getSuggestedLevel());
		$output['changes'] = [];

		$contexts = [
			'class',
			'enum',
			'function',
			'interface',
			'trait',
		];

		$differences = $this->report->getDifferences();
		foreach ($contexts as $context) {
			if ( ! isset($differences[$context])) {
				continue;
			}
			foreach ($this->levels as $level) {
				$reportForLevel = $differences[$context][$level];
				/** @var \PHPSemVerChecker\Operation\Operation $operation */
				foreach ($reportForLevel as $operation) {
					$output['changes'][$context][] = [
						'level'    => Level::toString($level),
						'location' => $operation->getLocation(),
						'line'     => $operation->getLine(),
						'target'   => $operation->getTarget(),
						'reason'   => $operation->getReason(),
						'code'     => $operation->getCode(),
					];
				}
			}
		}

		return $output;
	}

	public function output()
	{
		$this->filesystem->write($this->path, json_encode($this->getOutput(), JSON_PRETTY_PRINT));
	}
}
