<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\ClassAbstractAdded;
use PHPSemVerChecker\Operation\ClassAbstractRemoved;
use PHPSemVerChecker\Operation\ClassAdded;
use PHPSemVerChecker\Operation\ClassCaseChanged;
use PHPSemVerChecker\Operation\ClassFinalAdded;
use PHPSemVerChecker\Operation\ClassFinalRemoved;
use PHPSemVerChecker\Operation\ClassInterfaceAdded;
use PHPSemVerChecker\Operation\ClassInterfaceRemoved;
use PHPSemVerChecker\Operation\ClassParentChanged;
use PHPSemVerChecker\Operation\ClassParentChangedMethodsPreserved;
use PHPSemVerChecker\Operation\ClassReadonlyAdded;
use PHPSemVerChecker\Operation\ClassReadonlyRemoved;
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

		$classesBefore = InternalFilter::filter($registryBefore->data['class']);
		$classesAfter = InternalFilter::filter($registryAfter->data['class']);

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

				$this->compareClassModifiers($report, $fileBefore, $classBefore, $fileAfter, $classAfter);
				$this->compareInheritance($report, $registryBefore, $registryAfter, $fileBefore, $classBefore, $fileAfter, $classAfter);

				$supertypeMethodsBefore = SupertypeResolver::getSupertypeMethodNames($registryBefore, $classBefore);
				$supertypeMethodsAfter = SupertypeResolver::getSupertypeMethodNames($registryAfter, $classAfter);
				$analyzers = [
					new ClassMethodAnalyzer('class', $fileBefore, $fileAfter, $this->getSupertypeConstructor($registryBefore, $registryAfter, $classAfter), $supertypeMethodsBefore, $supertypeMethodsAfter),
					new PropertyAnalyzer('class', $fileBefore, $fileAfter),
					new ConstantAnalyzer('class', $fileBefore, $fileAfter),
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
	 * Compare the modifiers (final, abstract, readonly) of two versions
	 * of the same class and report every difference.
	 *
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param string|null                     $fileBefore
	 * @param \PhpParser\Node\Stmt\Class_     $classBefore
	 * @param string|null                     $fileAfter
	 * @param \PhpParser\Node\Stmt\Class_     $classAfter
	 * @return void
	 */
	protected function compareClassModifiers(Report $report, ?string $fileBefore, Class_ $classBefore, ?string $fileAfter, Class_ $classAfter): void
	{
		if ($classBefore->isFinal() !== $classAfter->isFinal()) {
			$operation = $classAfter->isFinal() ? ClassFinalAdded::class : ClassFinalRemoved::class;
			$report->addClass(new $operation($fileBefore, $classBefore, $fileAfter, $classAfter));
		}

		if ($classBefore->isAbstract() !== $classAfter->isAbstract()) {
			$operation = $classAfter->isAbstract() ? ClassAbstractAdded::class : ClassAbstractRemoved::class;
			$report->addClass(new $operation($fileBefore, $classBefore, $fileAfter, $classAfter));
		}

		if ($classBefore->isReadonly() !== $classAfter->isReadonly()) {
			$operation = $classAfter->isReadonly() ? ClassReadonlyAdded::class : ClassReadonlyRemoved::class;
			$report->addClass(new $operation($fileBefore, $classBefore, $fileAfter, $classAfter));
		}
	}

	/**
	 * Compare the inheritance of two versions of the same class and
	 * report changes to the parent class and the implemented
	 * interfaces.
	 *
	 * @param \PHPSemVerChecker\Report\Report    $report
	 * @param \PHPSemVerChecker\Registry\Registry $registryBefore
	 * @param \PHPSemVerChecker\Registry\Registry $registryAfter
	 * @param string|null                        $fileBefore
	 * @param \PhpParser\Node\Stmt\Class_        $classBefore
	 * @param string|null                        $fileAfter
	 * @param \PhpParser\Node\Stmt\Class_        $classAfter
	 * @return void
	 */
	protected function compareInheritance(Report $report, Registry $registryBefore, Registry $registryAfter, ?string $fileBefore, Class_ $classBefore, ?string $fileAfter, Class_ $classAfter): void
	{
		$parentBefore = $classBefore->extends !== null ? $classBefore->extends->toString() : null;
		$parentAfter = $classAfter->extends !== null ? $classAfter->extends->toString() : null;
		if ($parentBefore !== $parentAfter) {
			if ($parentBefore !== null && $this->areParentMethodsPreserved($registryBefore, $registryAfter, $classBefore, $classAfter)) {
				$report->addClass(new ClassParentChangedMethodsPreserved($fileBefore, $classBefore, $fileAfter, $classAfter));
			} else {
				$report->addClass(new ClassParentChanged($fileBefore, $classBefore, $fileAfter, $classAfter));
			}
		}

		$interfacesBefore = array_map(static fn ($interface) => $interface->toString(), $classBefore->implements);
		$interfacesAfter = array_map(static fn ($interface) => $interface->toString(), $classAfter->implements);

		if (array_diff($interfacesBefore, $interfacesAfter)) {
			$report->addClass(new ClassInterfaceRemoved($fileBefore, $classBefore, $fileAfter, $classAfter));
		}
		if (array_diff($interfacesAfter, $interfacesBefore)) {
			$report->addClass(new ClassInterfaceAdded($fileBefore, $classBefore, $fileAfter, $classAfter));
		}
	}

	/**
	 * Determine whether all public/protected methods inherited from the
	 * previous parent hierarchy are still concretely available on the class
	 * after its parent changed.
	 */
	protected function areParentMethodsPreserved(Registry $registryBefore, Registry $registryAfter, Class_ $classBefore, Class_ $classAfter): bool
	{
		$parentMethods = SupertypeResolver::getParentChainMethodNames($registryBefore, $classBefore);
		if ($parentMethods === null) {
			return false;
		}

		$afterMethods = SupertypeResolver::getConcreteMethodNames($registryAfter, $classAfter);
		foreach ($parentMethods as $methodName => $_) {
			if ( ! isset($afterMethods[$methodName])) {
				return false;
			}
		}
		return true;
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

			if ( ! InternalFilter::isInternal($supertype)) {
				foreach ($supertype->getMethods() as $method) {
					if ($method->name->toLowerString() === '__construct' && ! InternalFilter::isInternal($method)) {
						return $method;
					}
				}
			}

			$className = $supertype->extends !== null ? $supertype->extends->toString() : null;
		}
		return null;
	}
}
