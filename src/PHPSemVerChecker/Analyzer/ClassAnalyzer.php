<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPSemVerChecker\Operation\ClassAdded;
use PHPSemVerChecker\Operation\ClassCaseChanged;
use PHPSemVerChecker\Operation\ClassRemoved;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\Report\Report;

class ClassAnalyzer
{
	/**
	 * @var string
	 */
	protected $context = 'class';

	/**
	 * @param \PHPSemVerChecker\Registry\Registry $registryBefore
	 * @param \PHPSemVerChecker\Registry\Registry $registryAfter
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(Registry $registryBefore, Registry $registryAfter): Report
	{
		$report = new Report();

		$classesBefore = $registryBefore->data['class'];
		$classesAfter = $registryAfter->data['class'];

		$filesBeforeKeyed = [];
		$classesBeforeKeyed = [];
		foreach ($classesBefore as $key => $classBefore) {
			$filesBeforeKeyed[strtolower($key)] = $registryBefore->mapping['class'][$key];
			$classesBeforeKeyed[strtolower($key)] = $classBefore;
		}

		$filesAfterKeyed = [];
		$classesAfterKeyed = [];
		foreach ($classesAfter as $key => $classAfter) {
			$filesAfterKeyed[strtolower($key)] = $registryAfter->mapping['class'][$key];
			$classesAfterKeyed[strtolower($key)] = $classAfter;
		}

		$classNamesBefore = array_keys($classesBeforeKeyed);
		$classNamesAfter = array_keys($classesAfterKeyed);
		$added = array_diff($classNamesAfter, $classNamesBefore);
		$removed = array_diff($classNamesBefore, $classNamesAfter);
		$toVerify = array_intersect($classNamesBefore, $classNamesAfter);

		foreach ($removed as $key) {
			$fileBefore = $filesBeforeKeyed[$key];
			$classBefore = $classesBeforeKeyed[$key];

			$data = new ClassRemoved($fileBefore, $classBefore);
			$report->addClass($data);
		}

		foreach ($toVerify as $key) {
			$fileBefore = $filesBeforeKeyed[$key];
			/** @var \PhpParser\Node\Stmt\Class_ $classBefore */
			$classBefore = $classesBeforeKeyed[$key];
			$fileAfter = $filesAfterKeyed[$key];
			/** @var \PhpParser\Node\Stmt\Class_ $classBefore */
			$classAfter = $classesAfterKeyed[$key];

			// Leave non-strict comparison here
			if ($classBefore != $classAfter) {
				// Check for case change of class name.
				// If we entered this section then the normalized names (lowercase) were equal.
				if ($classBefore->name->toString() !== $classAfter->name->toString()) {
					$report->add(
						$this->context,
						new ClassCaseChanged(
							$fileBefore,
							$classBefore,
							$fileAfter,
							$classAfter
						)
					);
				}

				$analyzers = [
					new ClassMethodAnalyzer('class', $fileBefore, $fileAfter, $this->getSupertypeConstructor($registryBefore, $registryAfter, $classAfter)),
					new PropertyAnalyzer('class', $fileBefore, $fileAfter),
				];

				foreach ($analyzers as $analyzer) {
					$internalReport = $analyzer->analyze($classBefore, $classAfter);
					$report->merge($internalReport);
				}
			}
		}

		foreach ($added as $key) {
			$fileAfter = $filesAfterKeyed[$key];
			$classAfter = $classesAfterKeyed[$key];

			$data = new ClassAdded($fileAfter, $classAfter);
			$report->addClass($data);
		}

		return $report;
	}

	/**
	 * Find the constructor of the supertype of the given class by walking
	 * up the inheritance chain. Classes are looked up in the "after"
	 * registry first, then in the "before" registry.
	 *
	 * @param \PHPSemVerChecker\Registry\Registry $registryBefore
	 * @param \PHPSemVerChecker\Registry\Registry $registryAfter
	 * @param \PhpParser\Node\Stmt\Class_         $class
	 * @return \PhpParser\Node\Stmt\ClassMethod|null
	 */
	protected function getSupertypeConstructor(Registry $registryBefore, Registry $registryAfter, Class_ $class): ?ClassMethod
	{
		$className = $class->extends !== null ? $class->extends->toString() : null;
		$seenClasses = [];
		while ($className !== null && !isset($seenClasses[$className])) {
			$seenClasses[$className] = true;

			$supertype = null;
			foreach ([$registryAfter, $registryBefore] as $registry) {
				if (isset($registry->data['class'][$className])) {
					$supertype = $registry->data['class'][$className];
					break;
				}
			}
			// The supertype is not part of the scanned code (external
			// dependency), so we cannot inspect its constructor.
			if ($supertype === null) {
				return null;
			}

			foreach ($supertype->getMethods() as $method) {
				if ($method->name->toLowerString() === '__construct') {
					return $method;
				}
			}

			$className = $supertype->extends !== null ? $supertype->extends->toString() : null;
		}
		return null;
	}
}
