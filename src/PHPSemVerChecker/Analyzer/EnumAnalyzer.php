<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt\Enum_;
use PHPSemVerChecker\Comparator\Node;
use PHPSemVerChecker\Comparator\Type;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\EnumAdded;
use PHPSemVerChecker\Operation\EnumBackingTypeChanged;
use PHPSemVerChecker\Operation\EnumCaseAdded;
use PHPSemVerChecker\Operation\EnumCaseRemoved;
use PHPSemVerChecker\Operation\EnumCaseValueChanged;
use PHPSemVerChecker\Operation\EnumInterfaceAdded;
use PHPSemVerChecker\Operation\EnumInterfaceRemoved;
use PHPSemVerChecker\Operation\EnumRemoved;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\Report\Report;

class EnumAnalyzer
{
	/**
	 * @param \PHPSemVerChecker\Registry\Registry $registryBefore
	 * @param \PHPSemVerChecker\Registry\Registry $registryAfter
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(Registry $registryBefore, Registry $registryAfter): Report
	{
		$report = new Report();

		$enumsBefore = InternalFilter::filter($registryBefore->data['enum']);
		$enumsAfter = InternalFilter::filter($registryAfter->data['enum']);

		$filesBeforeKeyed = [];
		$enumsBeforeKeyed = [];
		foreach ($enumsBefore as $key => $enumBefore) {
			$filesBeforeKeyed[strtolower($key)] = $registryBefore->mapping['enum'][$key];
			$enumsBeforeKeyed[strtolower($key)] = $enumBefore;
		}

		$filesAfterKeyed = [];
		$enumsAfterKeyed = [];
		foreach ($enumsAfter as $key => $enumAfter) {
			$filesAfterKeyed[strtolower($key)] = $registryAfter->mapping['enum'][$key];
			$enumsAfterKeyed[strtolower($key)] = $enumAfter;
		}

		$enumNamesBefore = array_keys($enumsBeforeKeyed);
		$enumNamesAfter = array_keys($enumsAfterKeyed);
		$added = array_diff($enumNamesAfter, $enumNamesBefore);
		$removed = array_diff($enumNamesBefore, $enumNamesAfter);
		$toVerify = array_intersect($enumNamesBefore, $enumNamesAfter);

		foreach ($removed as $key) {
			$data = new EnumRemoved($filesBeforeKeyed[$key], $enumsBeforeKeyed[$key]);
			$report->addEnum($data);
		}

		foreach ($toVerify as $key) {
			$fileBefore = $filesBeforeKeyed[$key];
			/** @var \PhpParser\Node\Stmt\Enum_ $enumBefore */
			$enumBefore = $enumsBeforeKeyed[$key];
			$fileAfter = $filesAfterKeyed[$key];
			/** @var \PhpParser\Node\Stmt\Enum_ $enumAfter */
			$enumAfter = $enumsAfterKeyed[$key];

			// Leave non-strict comparison here
			if ($enumBefore != $enumAfter) {
				$this->compareBackingType($report, $fileBefore, $enumBefore, $fileAfter, $enumAfter);
				$this->compareInterfaces($report, $fileBefore, $enumBefore, $fileAfter, $enumAfter);
				$this->compareCases($report, $fileBefore, $enumBefore, $fileAfter, $enumAfter);

				$methodAnalyzer = new ClassMethodAnalyzer('enum', $fileBefore, $fileAfter);
				$report->merge($methodAnalyzer->analyze($enumBefore, $enumAfter));

				$constantAnalyzer = new ConstantAnalyzer('enum', $fileBefore, $fileAfter);
				$report->merge($constantAnalyzer->analyze($enumBefore, $enumAfter));
			}
		}

		foreach ($added as $key) {
			$data = new EnumAdded($filesAfterKeyed[$key], $enumsAfterKeyed[$key]);
			$report->addEnum($data);
		}

		return $report;
	}

	/**
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param string|null                     $fileBefore
	 * @param \PhpParser\Node\Stmt\Enum_      $enumBefore
	 * @param string|null                     $fileAfter
	 * @param \PhpParser\Node\Stmt\Enum_      $enumAfter
	 * @return void
	 */
	protected function compareBackingType(Report $report, ?string $fileBefore, Enum_ $enumBefore, ?string $fileAfter, Enum_ $enumAfter): void
	{
		$backingTypeBefore = Type::get($enumBefore->scalarType);
		$backingTypeAfter = Type::get($enumAfter->scalarType);
		if ($backingTypeBefore === $backingTypeAfter) {
			return;
		}
		$report->addEnum(new EnumBackingTypeChanged($fileBefore, $enumBefore, $fileAfter, $enumAfter));
	}

	/**
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param string|null                     $fileBefore
	 * @param \PhpParser\Node\Stmt\Enum_      $enumBefore
	 * @param string|null                     $fileAfter
	 * @param \PhpParser\Node\Stmt\Enum_      $enumAfter
	 * @return void
	 */
	protected function compareInterfaces(Report $report, ?string $fileBefore, Enum_ $enumBefore, ?string $fileAfter, Enum_ $enumAfter): void
	{
		$interfacesBefore = array_map(static fn ($interface) => $interface->toString(), $enumBefore->implements);
		$interfacesAfter = array_map(static fn ($interface) => $interface->toString(), $enumAfter->implements);

		if (array_diff($interfacesAfter, $interfacesBefore)) {
			$report->addEnum(new EnumInterfaceAdded($fileBefore, $enumBefore, $fileAfter, $enumAfter));
		}
		if (array_diff($interfacesBefore, $interfacesAfter)) {
			$report->addEnum(new EnumInterfaceRemoved($fileBefore, $enumBefore, $fileAfter, $enumAfter));
		}
	}

	/**
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param string|null                     $fileBefore
	 * @param \PhpParser\Node\Stmt\Enum_      $enumBefore
	 * @param string|null                     $fileAfter
	 * @param \PhpParser\Node\Stmt\Enum_      $enumAfter
	 * @return void
	 */
	protected function compareCases(Report $report, ?string $fileBefore, Enum_ $enumBefore, ?string $fileAfter, Enum_ $enumAfter): void
	{
		$casesBefore = [];
		foreach ($enumBefore->stmts as $stmt) {
			if ($stmt instanceof \PhpParser\Node\Stmt\EnumCase && ! InternalFilter::isInternal($stmt)) {
				$casesBefore[$stmt->name->toString()] = $stmt;
			}
		}

		$casesAfter = [];
		foreach ($enumAfter->stmts as $stmt) {
			if ($stmt instanceof \PhpParser\Node\Stmt\EnumCase && ! InternalFilter::isInternal($stmt)) {
				$casesAfter[$stmt->name->toString()] = $stmt;
			}
		}

		$caseNamesBefore = array_keys($casesBefore);
		$caseNamesAfter = array_keys($casesAfter);
		$casesAdded = array_diff($caseNamesAfter, $caseNamesBefore);
		$casesRemoved = array_diff($caseNamesBefore, $caseNamesAfter);
		$casesToVerify = array_intersect($caseNamesBefore, $caseNamesAfter);

		foreach ($casesRemoved as $name) {
			$report->addEnum(new EnumCaseRemoved($fileBefore, $enumBefore, $casesBefore[$name]));
		}

		foreach ($casesToVerify as $name) {
			$caseBefore = $casesBefore[$name];
			$caseAfter = $casesAfter[$name];
			if ($this->isSameValue($caseBefore->expr, $caseAfter->expr)) {
				continue;
			}
			$report->addEnum(new EnumCaseValueChanged($fileAfter, $enumAfter, $caseAfter));
		}

		foreach ($casesAdded as $name) {
			$report->addEnum(new EnumCaseAdded($fileAfter, $enumAfter, $casesAfter[$name]));
		}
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
