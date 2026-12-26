<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Impact;

use JsonException;
use PHPSemVerChecker\Report\Report;
use RuntimeException;

class ImpactAnalyzer
{
	/**
	 * @var ProjectIndex
	 */
	private $index;
	/**
	 * @var array<string, string[]>
	 */
	private $subtypeCache = [];

	/**
	 * @param string $projectDirectory
	 * @param string $compareResultsPath
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(string $projectDirectory, string $compareResultsPath): Report
	{
		if ( ! is_file($compareResultsPath)) {
			throw new RuntimeException(sprintf('Compare results file not found: %s', $compareResultsPath));
		}
		$contents = file_get_contents($compareResultsPath);
		if ($contents === false) {
			throw new RuntimeException(sprintf('Could not read compare results file: %s', $compareResultsPath));
		}
		try {
			$results = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException $exception) {
			throw new RuntimeException(sprintf('Could not parse compare results file %s: %s', $compareResultsPath, $exception->getMessage()), 0, $exception);
		}
		if ( ! is_array($results) || ! isset($results['changes']) || ! is_array($results['changes'])) {
			throw new RuntimeException(sprintf('Invalid compare results file: %s', $compareResultsPath));
		}

		$this->index = ProjectIndex::fromDirectory($projectDirectory);
		$this->subtypeCache = [];

		$report = new Report();
		foreach (['class', 'enum', 'function', 'interface', 'trait'] as $context) {
			$changes = $results['changes'][$context] ?? [];
			if ( ! is_array($changes)) {
				continue;
			}
			foreach ($changes as $change) {
				if ( ! is_array($change)) {
					continue;
				}
				if ($this->isImpacted($context, $change)) {
					$report->add($context, new ReportedChange($change));
				}
			}
		}

		return $report;
	}

	private function isImpacted(string $context, array $change): bool
	{
		$reason = $this->stripVisibility((string) ($change['reason'] ?? ''));
		$target = (string) ($change['target'] ?? '');

		if ($context === 'function') {
			return $this->isFunctionImpacted($reason, $target);
		}

		$separator = strrpos($target, '::');
		if ($separator === false) {
			return $this->isTypeImpacted($context, $reason, $this->normalize($target));
		}

		$owner = $this->normalize(substr($target, 0, $separator));
		$member = substr($target, $separator + 2);
		if (str_starts_with($member, '$')) {
			return $this->isPropertyImpacted($reason, $owner, $this->normalize(substr($member, 1)));
		}
		if (str_contains($reason, 'Constant') || str_contains($reason, 'Enum case')) {
			return $this->isConstantImpacted($reason, $owner, $this->normalize($member));
		}
		return $this->isMethodImpacted($context, $reason, $owner, $this->normalize($member));
	}

	private function isFunctionImpacted(string $reason, string $target): bool
	{
		$functionName = $this->normalize(str_replace('::', '\\', $target));
		$parts = explode('\\', $functionName);
		$shortName = end($parts);
		$called = isset($this->index->functionCalls[$functionName]) || isset($this->index->functionCalls[$shortName]);

		if ($reason === 'Function has been added.') {
			return isset($this->index->functions[$functionName]);
		}
		if ($reason === 'Function implementation changed.' || $reason === 'Function name case was changed.') {
			return false;
		}
		if ($reason === 'Function has been removed.' || str_starts_with($reason, 'Function parameter') || str_starts_with($reason, 'Function return type')) {
			return $called;
		}
		return $called;
	}

	private function isTypeImpacted(string $context, string $reason, string $owner): bool
	{
		if ($reason === 'Class was removed.' || $reason === 'Enum was removed.' || $reason === 'Interface was removed.' || $reason === 'Trait was removed.') {
			return $this->referencesType($owner) || $this->hasSubtypes($owner);
		}
		if ($reason === 'Class was added.' || $reason === 'Enum was added.' || $reason === 'Interface was added.' || $reason === 'Trait was added.') {
			return isset($this->index->classLikes[$owner]);
		}
		if ($reason === 'Class final modifier added.' || $reason === 'Class readonly modifier added.') {
			return $this->hasSubtypes($owner);
		}
		if ($reason === 'Class abstract modifier added.') {
			return $this->isInstantiated($owner) || $this->hasSubtypes($owner);
		}
		if ($reason === 'Class parent changed.' || $reason === 'Class parent changed with all methods preserved.') {
			return $this->hasSubtypes($owner) || $this->referencesType($owner);
		}
		if ($reason === 'Class interface removed.' || $reason === 'Enum interface removed.') {
			return $this->referencesType($owner) || $this->hasSubtypes($owner);
		}
		if ($reason === 'Interface parent added.') {
			return $this->hasSubtypes($owner);
		}
		if ($reason === 'Interface parent removed.') {
			return $this->referencesType($owner) || $this->hasSubtypes($owner);
		}
		if ($reason === 'Enum backing type changed.') {
			return $this->referencesType($owner);
		}

		// Added interfaces, removed modifiers, widened visibility, and name case changes do not require code changes.
		return false;
	}

	private function isPropertyImpacted(string $reason, string $owner, string $property): bool
	{
		if ($reason === 'Property has been added.') {
			return $this->subtypeDeclaresProperty($owner, $property);
		}
		if ($reason === 'Property visibility widened.' || $reason === 'Property readonly modifier removed.') {
			return false;
		}
		if ($reason === 'Property has been removed.' || str_starts_with($reason, 'Property type') || $reason === 'Property visibility narrowed.' || $reason === 'Property readonly modifier added.' || $reason === 'Property static modifier added.' || $reason === 'Property static modifier removed.' || $reason === 'Property default value changed.') {
			return $this->propertyReferenced($owner, $property);
		}
		return false;
	}

	private function isConstantImpacted(string $reason, string $owner, string $constant): bool
	{
		if ($reason === 'Constant added.' || $reason === 'Enum case added.') {
			return $this->subtypeDeclaresConstant($owner, $constant);
		}
		if ($reason === 'Constant visibility widened.') {
			return false;
		}
		if ($reason === 'Constant removed.' || $reason === 'Constant value changed.' || $reason === 'Constant visibility narrowed.' || $reason === 'Enum case removed.' || $reason === 'Enum case value changed.') {
			return $this->constantReferenced($owner, $constant) || $this->subtypeDeclaresConstant($owner, $constant);
		}
		return false;
	}

	private function isMethodImpacted(string $context, string $reason, string $owner, string $method): bool
	{
		if ($reason === 'New constructor (does not match supertype).') {
			return $this->isInstantiated($owner) || $this->anySubtypeDeclaresMethod($owner, '__construct');
		}
		if ($reason === 'Method has been added.' || $reason === 'Method has been added (exists in supertype).') {
			if ($context === 'interface') {
				foreach ($this->subtypesOf($owner) as $subtype) {
					$entry = $this->index->classLikes[$subtype];
					if (in_array($entry['kind'], ['class', 'enum'], true) && ! $this->projectClassHasMethod($subtype, $method)) {
						return true;
					}
				}
				return false;
			}
			return $this->anySubtypeDeclaresMethod($owner, $method);
		}
		if ($reason === 'Method has been removed.' || $reason === 'Method has been removed (exists in supertype).') {
			return $this->anySubtypeDeclaresMethod($owner, $method) || $this->projectCallsMethod($owner, $method);
		}
		if ($reason === 'Method implementation changed.' || $reason === 'Method name case was changed.') {
			return false;
		}
		if ($reason === 'Method final modifier removed.' || $reason === 'Method abstract modifier removed.' || $reason === 'Method visibility widened.') {
			return false;
		}
		if ($reason === 'Method final modifier added.') {
			return $this->anySubtypeDeclaresMethod($owner, $method);
		}
		if ($reason === 'Method abstract modifier added.') {
			if ($this->isInstantiated($owner)) {
				return true;
			}
			foreach ($this->subtypesOf($owner) as $subtype) {
				if ( ! $this->projectClassHasMethod($subtype, $method)) {
					return true;
				}
			}
			return false;
		}

		// Parameter, return type, visibility, and modifier changes affect callers and overrides.
		if (str_starts_with($reason, 'Method parameter') || str_starts_with($reason, 'Method return type') || $reason === 'Method visibility narrowed.' || $reason === 'Method static modifier added.' || $reason === 'Method static modifier removed.') {
			return $this->projectCallsMethod($owner, $method) || $this->anySubtypeDeclaresMethod($owner, $method);
		}

		return false;
	}

	private function stripVisibility(string $reason): string
	{
		return preg_replace('/^\[[^\]]+\]\s*/', '', $reason) ?? $reason;
	}

	private function normalize(string $name): string
	{
		return strtolower(ltrim($name, '\\'));
	}

	private function referencesType(string $owner): bool
	{
		return isset($this->index->typeReferences[$owner]);
	}

	private function isInstantiated(string $owner): bool
	{
		if (isset($this->index->instantiations[$owner])) {
			return true;
		}
		foreach ($this->subtypesOf($owner) as $subtype) {
			if (isset($this->index->instantiations[$subtype])) {
				return true;
			}
		}
		return false;
	}

	private function hasSubtypes(string $owner): bool
	{
		return $this->subtypesOf($owner) !== [];
	}

	/**
	 * @return string[]
	 */
	private function subtypesOf(string $owner): array
	{
		if (isset($this->subtypeCache[$owner])) {
			return $this->subtypeCache[$owner];
		}
		$subtypes = [];
		foreach (array_keys($this->index->classLikes) as $className) {
			if ($className === $owner) {
				continue;
			}
			if ($this->isStrictSubtypeOf($className, $owner, [])) {
				$subtypes[] = $className;
			}
		}
		$this->subtypeCache[$owner] = $subtypes;
		return $subtypes;
	}

	private function isStrictSubtypeOf(string $className, string $owner, array $visited): bool
	{
		if (isset($visited[$className])) {
			return false;
		}
		$visited[$className] = true;
		$entry = $this->index->classLikes[$className] ?? null;
		if ($entry === null) {
			return false;
		}
		$relations = array_merge(
			$entry['parent'] !== null ? [$entry['parent']] : [],
			$entry['interfaces'],
			$entry['traits']
		);
		foreach ($relations as $relation) {
			if ($relation === $owner) {
				return true;
			}
			if (isset($this->index->classLikes[$relation]) && $this->isStrictSubtypeOf($relation, $owner, $visited)) {
				return true;
			}
		}
		return false;
	}

	private function anySubtypeDeclaresMethod(string $owner, string $method): bool
	{
		foreach ($this->subtypesOf($owner) as $subtype) {
			if ($this->projectClassHasMethod($subtype, $method)) {
				return true;
			}
		}
		return false;
	}

	private function projectClassHasMethod(string $className, string $method): bool
	{
		if (isset($this->index->classLikes[$className]['methods'][$method])) {
			return true;
		}
		$entry = $this->index->classLikes[$className] ?? null;
		if ($entry === null) {
			return false;
		}
		if ($entry['parent'] !== null && isset($this->index->classLikes[$entry['parent']]) && $this->projectClassHasMethod($entry['parent'], $method)) {
			return true;
		}
		foreach ($entry['traits'] as $trait) {
			if (isset($this->index->classLikes[$trait]) && $this->projectClassHasMethod($trait, $method)) {
				return true;
			}
		}
		return false;
	}

	private function subtypeDeclaresProperty(string $owner, string $property): bool
	{
		foreach ($this->subtypesOf($owner) as $subtype) {
			if (isset($this->index->classLikes[$subtype]['properties'][$property])) {
				return true;
			}
		}
		return false;
	}

	private function subtypeDeclaresConstant(string $owner, string $constant): bool
	{
		foreach ($this->subtypesOf($owner) as $subtype) {
			$entry = $this->index->classLikes[$subtype];
			if (isset($entry['constants'][$constant]) || isset($entry['cases'][$constant])) {
				return true;
			}
		}
		return false;
	}

	private function propertyReferenced(string $owner, string $property): bool
	{
		$classes = array_merge([$owner], $this->subtypesOf($owner));
		foreach ($classes as $class) {
			if (isset($this->index->staticPropertyFetches[$class][$property])) {
				return true;
			}
			if (isset($this->index->thisPropertyAccesses[$class][$property])) {
				return true;
			}
		}
		foreach ($this->subtypesOf($owner) as $subtype) {
			if (isset($this->index->classLikes[$subtype]['properties'][$property])) {
				return true;
			}
		}
		return isset($this->index->propertyFetches[$property]) && ($this->referencesType($owner) || $this->hasSubtypes($owner));
	}

	private function constantReferenced(string $owner, string $constant): bool
	{
		$classes = array_merge([$owner], $this->subtypesOf($owner));
		foreach ($classes as $class) {
			if (isset($this->index->classConstFetches[$class][$constant])) {
				return true;
			}
		}
		return false;
	}

	private function projectCallsMethod(string $owner, string $method): bool
	{
		$classes = array_merge([$owner], $this->subtypesOf($owner));
		foreach ($classes as $class) {
			if (isset($this->index->thisMethodCalls[$class][$method]) || isset($this->index->staticCalls[$class][$method])) {
				return true;
			}
		}
		if (isset($this->index->methodCalls[$method]) && ($this->referencesType($owner) || $this->hasSubtypes($owner))) {
			return true;
		}
		return false;
	}
}
