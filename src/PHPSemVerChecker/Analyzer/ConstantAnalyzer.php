<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassConst;
use PHPSemVerChecker\Comparator\Node;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\ConstantAdded;
use PHPSemVerChecker\Operation\ConstantRemoved;
use PHPSemVerChecker\Operation\ConstantValueChanged;
use PHPSemVerChecker\Operation\ConstantVisibilityNarrowed;
use PHPSemVerChecker\Operation\ConstantVisibilityWidened;
use PHPSemVerChecker\Operation\Visibility;
use PHPSemVerChecker\Report\Report;

class ConstantAnalyzer
{
	/**
	 * @var string
	 */
	protected $context;
	/**
	 * @var null|string
	 */
	protected $fileBefore;
	/**
	 * @var null|string
	 */
	protected $fileAfter;

	/**
	 * @param string      $context
	 * @param string|null $fileBefore
	 * @param string|null $fileAfter
	 */
	public function __construct(string $context, ?string $fileBefore = null, ?string $fileAfter = null)
	{
		$this->context = $context;
		$this->fileBefore = $fileBefore;
		$this->fileAfter = $fileAfter;
	}

	/**
	 * @param \PhpParser\Node\Stmt $contextBefore
	 * @param \PhpParser\Node\Stmt $contextAfter
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(Stmt $contextBefore, Stmt $contextAfter): Report
	{
		$report = new Report();

		$constantsBefore = $this->getConstants($contextBefore);
		$constantsAfter = $this->getConstants($contextAfter);

		$constantNamesBefore = array_keys($constantsBefore);
		$constantNamesAfter = array_keys($constantsAfter);
		$constantsAdded = array_diff($constantNamesAfter, $constantNamesBefore);
		$constantsRemoved = array_diff($constantNamesBefore, $constantNamesAfter);
		$constantsToVerify = array_intersect($constantNamesBefore, $constantNamesAfter);

		foreach ($constantsRemoved as $name) {
			$data = new ConstantRemoved($this->context, $this->fileBefore, $contextBefore, $constantsBefore[$name]['const'], $name);
			$report->add($this->context, $data);
		}

		foreach ($constantsToVerify as $name) {
			$constBefore = $constantsBefore[$name];
			$constAfter = $constantsAfter[$name];

			if ($this->isSameValue($constBefore['item']->value, $constAfter['item']->value)) {
				continue;
			}

			$data = new ConstantValueChanged($this->context, $this->fileAfter, $contextAfter, $constAfter['const'], $name);
			$report->add($this->context, $data);
		}

		foreach ($constantsToVerify as $name) {
			if ( ! in_array($this->context, ['class', 'enum', 'trait'], true)) {
				continue;
			}
			$constBefore = $constantsBefore[$name];
			$constAfter = $constantsAfter[$name];

			$visibilityBefore = Visibility::getForContext($constBefore['const']);
			$visibilityAfter = Visibility::getForContext($constAfter['const']);
			if ($visibilityBefore === $visibilityAfter) {
				continue;
			}
			// Lower rank means more visible (public=0, protected=1, private=2).
			$operation = $visibilityAfter > $visibilityBefore ? ConstantVisibilityNarrowed::class : ConstantVisibilityWidened::class;
			$data = new $operation($this->context, $this->fileAfter, $contextAfter, $constAfter['const'], $name);
			$report->add($this->context, $data);
		}

		foreach ($constantsAdded as $name) {
			$data = new ConstantAdded($this->context, $this->fileAfter, $contextAfter, $constantsAfter[$name]['const'], $name);
			$report->add($this->context, $data);
		}

		return $report;
	}

	/**
	 * @param \PhpParser\Node\Stmt $context
	 * @return array
	 */
	protected function getConstants(Stmt $context): array
	{
		$constants = [];
		foreach ($context->stmts as $stmt) {
			if ($stmt instanceof ClassConst && ! InternalFilter::isInternal($stmt)) {
				foreach ($stmt->consts as $item) {
					$constants[$item->name->toString()] = [
						'const' => $stmt,
						'item'  => $item,
					];
				}
			}
		}
		return $constants;
	}

	/**
	 * @param \PhpParser\Node\Expr|null $valueBefore
	 * @param \PhpParser\Node\Expr|null $valueAfter
	 * @return bool
	 */
	protected function isSameValue($valueBefore, $valueAfter): bool
	{
		if ($valueBefore === null && $valueAfter === null) {
			return true;
		}
		if (($valueBefore === null) !== ($valueAfter === null)) {
			return false;
		}
		return Node::isEqual($valueBefore, $valueAfter);
	}
}
