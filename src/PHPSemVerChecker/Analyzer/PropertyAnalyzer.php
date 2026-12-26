<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Property;
use PHPSemVerChecker\Comparator\Node;
use PHPSemVerChecker\Comparator\Type;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\PropertyAdded;
use PHPSemVerChecker\Operation\PropertyDefaultValueChanged;
use PHPSemVerChecker\Operation\PropertyReadonlyAdded;
use PHPSemVerChecker\Operation\PropertyReadonlyRemoved;
use PHPSemVerChecker\Operation\PropertyRemoved;
use PHPSemVerChecker\Operation\PropertyStaticAdded;
use PHPSemVerChecker\Operation\PropertyStaticRemoved;
use PHPSemVerChecker\Operation\PropertyTypeAdded;
use PHPSemVerChecker\Operation\PropertyTypeChanged;
use PHPSemVerChecker\Operation\PropertyTypeRemoved;
use PHPSemVerChecker\Operation\PropertyVisibilityNarrowed;
use PHPSemVerChecker\Operation\PropertyVisibilityWidened;
use PHPSemVerChecker\Operation\Visibility;
use PHPSemVerChecker\Report\Report;

class PropertyAnalyzer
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

		$propertiesBefore = $this->getProperties($contextBefore);
		$propertiesAfter = $this->getProperties($contextAfter);

		$propertiesBeforeKeyed = [];
		foreach ($propertiesBefore as $property) {
			$propertiesBeforeKeyed[$this->getName($property)] = $property;
		}

		$propertiesAfterKeyed = [];
		foreach ($propertiesAfter as $property) {
			$propertiesAfterKeyed[$this->getName($property)] = $property;
		}

		$propertyNamesBefore = array_keys($propertiesBeforeKeyed);
		$propertyNamesAfter = array_keys($propertiesAfterKeyed);
		$propertiesAdded = array_diff($propertyNamesAfter, $propertyNamesBefore);
		$propertiesRemoved = array_diff($propertyNamesBefore, $propertyNamesAfter);
		$propertiesToVerify = array_intersect($propertyNamesBefore, $propertyNamesAfter);

		foreach ($propertiesRemoved as $property) {
			$propertyBefore = $propertiesBeforeKeyed[$property];
			$data = new PropertyRemoved($this->context, $this->fileBefore, $contextBefore, $propertyBefore);
			$report->add($this->context, $data);
		}

		foreach ($propertiesToVerify as $property) {
			$propertyBefore = $propertiesBeforeKeyed[$property];
			$propertyAfter = $propertiesAfterKeyed[$property];

			// Leave non-strict comparison here
			if ($propertyBefore != $propertyAfter) {
				$this->comparePropertyModifiers($report, $contextAfter, $propertyBefore, $propertyAfter);
				$this->comparePropertyType($report, $contextAfter, $propertyBefore, $propertyAfter);
				$this->comparePropertyDefault($report, $contextAfter, $propertyBefore, $propertyAfter);
			}
		}

		foreach ($propertiesAdded as $property) {
			$propertyAfter = $propertiesAfterKeyed[$property];
			$data = new PropertyAdded($this->context, $this->fileAfter, $contextAfter, $propertyAfter);
			$report->add($this->context, $data);
		}

		return $report;
	}

	/**
	 * Compare the modifiers (visibility, static, readonly) of two
	 * versions of the same property and report every difference.
	 *
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param \PhpParser\Node\Stmt            $contextAfter
	 * @param \PhpParser\Node\Stmt\Property   $propertyBefore
	 * @param \PhpParser\Node\Stmt\Property   $propertyAfter
	 * @return void
	 */
	protected function comparePropertyModifiers(Report $report, Stmt $contextAfter, Property $propertyBefore, Property $propertyAfter): void
	{
		$visibilityBefore = Visibility::getForContext($propertyBefore);
		$visibilityAfter = Visibility::getForContext($propertyAfter);
		if ($visibilityBefore !== $visibilityAfter) {
			// Lower rank means more visible (public=0, protected=1, private=2).
			$operation = $visibilityAfter > $visibilityBefore ? PropertyVisibilityNarrowed::class : PropertyVisibilityWidened::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $propertyAfter));
		}

		if ($propertyBefore->isStatic() !== $propertyAfter->isStatic()) {
			$operation = $propertyAfter->isStatic() ? PropertyStaticAdded::class : PropertyStaticRemoved::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $propertyAfter));
		}

		if ($propertyBefore->isReadonly() !== $propertyAfter->isReadonly()) {
			$operation = $propertyAfter->isReadonly() ? PropertyReadonlyAdded::class : PropertyReadonlyRemoved::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $propertyAfter));
		}
	}

	/**
	 * Compare the type of two versions of the same property and report
	 * if it was added, removed or changed.
	 *
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param \PhpParser\Node\Stmt            $contextAfter
	 * @param \PhpParser\Node\Stmt\Property   $propertyBefore
	 * @param \PhpParser\Node\Stmt\Property   $propertyAfter
	 * @return void
	 */
	protected function comparePropertyType(Report $report, Stmt $contextAfter, Property $propertyBefore, Property $propertyAfter): void
	{
		$typeBefore = Type::get($propertyBefore->type);
		$typeAfter = Type::get($propertyAfter->type);
		if ($typeBefore === $typeAfter) {
			return;
		}
		if ($typeBefore === null) {
			$operation = new PropertyTypeAdded($this->context, $this->fileAfter, $contextAfter, $propertyAfter);
		} elseif ($typeAfter === null) {
			$operation = new PropertyTypeRemoved($this->context, $this->fileAfter, $contextAfter, $propertyAfter);
		} else {
			$operation = new PropertyTypeChanged($this->context, $this->fileAfter, $contextAfter, $propertyAfter);
		}
		$report->add($this->context, $operation);
	}

	/**
	 * Compare the default value of two versions of the same property
	 * and report if it changed.
	 *
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param \PhpParser\Node\Stmt            $contextAfter
	 * @param \PhpParser\Node\Stmt\Property   $propertyBefore
	 * @param \PhpParser\Node\Stmt\Property   $propertyAfter
	 * @return void
	 */
	protected function comparePropertyDefault(Report $report, Stmt $contextAfter, Property $propertyBefore, Property $propertyAfter): void
	{
		$defaultBefore = $propertyBefore->props[0]->default;
		$defaultAfter = $propertyAfter->props[0]->default;
		if ($defaultBefore === null && $defaultAfter === null) {
			return;
		}
		if (($defaultBefore === null) !== ($defaultAfter === null) || ! Node::isEqual($defaultBefore, $defaultAfter)) {
			$report->add($this->context, new PropertyDefaultValueChanged($this->context, $this->fileAfter, $contextAfter, $propertyAfter));
		}
	}

	/**
	 * @param \PhpParser\Node\Stmt $context
	 * @return array
	 */
	protected function getProperties(Stmt $context): array
	{
		$properties = [];
		foreach ($context->stmts as $stmt) {
			if ($stmt instanceof Property && ! InternalFilter::isInternal($stmt)) {
				$properties[] = $stmt;
			}
		}
		return $properties;
	}

	/**
	 * @param \PhpParser\Node\Stmt\Property $property
	 * @return string
	 */
	protected function getName(Property $property): string
	{
		return $property->props[0]->name->toString();
	}
}
