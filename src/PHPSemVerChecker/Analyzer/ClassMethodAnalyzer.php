<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PHPSemVerChecker\Comparator\Implementation;
use PHPSemVerChecker\Comparator\Signature;
use PHPSemVerChecker\Comparator\Type;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\ClassMethodAdded;
use PHPSemVerChecker\Operation\ClassMethodAddedInSupertype;
use PHPSemVerChecker\Operation\ClassMethodCaseChanged;
use PHPSemVerChecker\Operation\ClassMethodImplementationChanged;
use PHPSemVerChecker\Operation\ClassMethodOperationUnary;
use PHPSemVerChecker\Operation\ClassMethodParameterAdded;
use PHPSemVerChecker\Operation\ClassMethodParameterDefaultAdded;
use PHPSemVerChecker\Operation\ClassMethodParameterDefaultRemoved;
use PHPSemVerChecker\Operation\ClassMethodParameterDefaultValueChanged;
use PHPSemVerChecker\Operation\ClassMethodParameterNameChanged;
use PHPSemVerChecker\Operation\ClassMethodParameterRemoved;
use PHPSemVerChecker\Operation\ClassMethodParameterTypingAdded;
use PHPSemVerChecker\Operation\ClassMethodParameterTypingRemoved;
use PHPSemVerChecker\Operation\ClassMethodRemoved;
use PHPSemVerChecker\Operation\ClassMethodRemovedInSupertype;
use PHPSemVerChecker\Operation\ConstructorAdded;
use PHPSemVerChecker\Operation\MethodAbstractAdded;
use PHPSemVerChecker\Operation\MethodAbstractRemoved;
use PHPSemVerChecker\Operation\MethodFinalAdded;
use PHPSemVerChecker\Operation\MethodFinalRemoved;
use PHPSemVerChecker\Operation\MethodParameterByRefAdded;
use PHPSemVerChecker\Operation\MethodParameterByRefRemoved;
use PHPSemVerChecker\Operation\MethodParameterVariadicAdded;
use PHPSemVerChecker\Operation\MethodParameterVariadicRemoved;
use PHPSemVerChecker\Operation\MethodReturnTypeAdded;
use PHPSemVerChecker\Operation\MethodReturnTypeChanged;
use PHPSemVerChecker\Operation\MethodReturnTypeRemoved;
use PHPSemVerChecker\Operation\MethodStaticAdded;
use PHPSemVerChecker\Operation\MethodStaticRemoved;
use PHPSemVerChecker\Operation\MethodVisibilityNarrowed;
use PHPSemVerChecker\Operation\MethodVisibilityWidened;
use PHPSemVerChecker\Operation\Visibility;
use PHPSemVerChecker\Report\Report;

class ClassMethodAnalyzer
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
	 * The constructor of the supertype (null if the supertype has no
	 * constructor or if there is no supertype).
	 *
	 * @var null|\PhpParser\Node\Stmt\ClassMethod
	 */
	protected $supertypeConstructor;
	/**
	 * Lowercase method names provided by supertypes before the change.
	 *
	 * @var array<string, bool>
	 */
	protected $supertypeMethodsBefore;
	/**
	 * Lowercase method names provided by supertypes after the change.
	 *
	 * @var array<string, bool>
	 */
	protected $supertypeMethodsAfter;

	/**
	 * @param string                                    $context
	 * @param string|null                               $fileBefore
	 * @param string|null                               $fileAfter
	 * @param \PhpParser\Node\Stmt\ClassMethod|null     $supertypeConstructor
	 * @param array<string, bool>                       $supertypeMethodsBefore
	 * @param array<string, bool>                       $supertypeMethodsAfter
	 */
	public function __construct(string $context, ?string $fileBefore = null, ?string $fileAfter = null, ?ClassMethod $supertypeConstructor = null, array $supertypeMethodsBefore = [], array $supertypeMethodsAfter = [])
	{
		$this->context = $context;
		$this->fileBefore = $fileBefore;
		$this->fileAfter = $fileAfter;
		$this->supertypeConstructor = $supertypeConstructor;
		$this->supertypeMethodsBefore = $supertypeMethodsBefore;
		$this->supertypeMethodsAfter = $supertypeMethodsAfter;
	}

	/**
	 * @param \PhpParser\Node\Stmt $contextBefore
	 * @param \PhpParser\Node\Stmt $contextAfter
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(Stmt $contextBefore, Stmt $contextAfter): Report
	{
		$report = new Report();

		$methodsBefore = InternalFilter::filter($contextBefore->getMethods());
		$methodsAfter = InternalFilter::filter($contextAfter->getMethods());

		$methodsBeforeKeyed = [];
		foreach ($methodsBefore as $method) {
			$methodsBeforeKeyed[$method->name->toLowerString()] = $method;
		}

		$methodsAfterKeyed = [];
		foreach ($methodsAfter as $method) {
			$methodsAfterKeyed[$method->name->toLowerString()] = $method;
		}

		$methodNamesBefore = array_keys($methodsBeforeKeyed);
		$methodNamesAfter = array_keys($methodsAfterKeyed);
		$methodsAdded = array_diff($methodNamesAfter, $methodNamesBefore);
		$methodsRemoved = array_diff($methodNamesBefore, $methodNamesAfter);
		$methodsToVerify = array_intersect($methodNamesBefore, $methodNamesAfter);

		// Here we only care about public methods as they are the only part of the API we care about

		// Removed methods can either be implemented in parent classes or not exist anymore
		foreach ($methodsRemoved as $method) {
			$methodBefore = $methodsBeforeKeyed[$method];
			$operation = isset($this->supertypeMethodsAfter[$method]) && $method !== '__construct'
				? ClassMethodRemovedInSupertype::class
				: ClassMethodRemoved::class;
			$data = new $operation($this->context, $this->fileBefore, $contextBefore, $methodBefore);
			$report->add($this->context, $data);
		}

		foreach ($methodsToVerify as $method) {
			/** @var \PhpParser\Node\Stmt\ClassMethod $methodBefore */
			$methodBefore = $methodsBeforeKeyed[strtolower($method)];
			/** @var \PhpParser\Node\Stmt\ClassMethod $methodAfter */
			$methodAfter = $methodsAfterKeyed[strtolower($method)];

			// Leave non-strict comparison here
			if ($methodBefore != $methodAfter) {
				// Detect method case changed.
				// If we entered this section then the normalized names (lowercase) were equal.
				if ($methodBefore->name->toString() !== $methodAfter->name->toString()) {
					$report->add(
						$this->context,
						new ClassMethodCaseChanged(
							$this->context,
							$this->fileBefore,
							$contextAfter,
							$methodBefore,
							$this->fileAfter,
							$contextAfter,
							$methodAfter
						)
					);
				}

				$this->compareMethodModifiers($report, $contextAfter, $methodBefore, $methodAfter);
				$this->compareMethodReturnType($report, $contextBefore, $methodBefore, $contextAfter, $methodAfter);

				$signatureResult = Signature::analyze($methodBefore->getParams(), $methodAfter->getParams());

				$changes = [
					'parameter_added'                 => ClassMethodParameterAdded::class,
					'parameter_removed'               => ClassMethodParameterRemoved::class,
					'parameter_renamed'               => ClassMethodParameterNameChanged::class,
					'parameter_typing_added'          => ClassMethodParameterTypingAdded::class,
					'parameter_typing_removed'        => ClassMethodParameterTypingRemoved::class,
					'parameter_default_added'         => ClassMethodParameterDefaultAdded::class,
					'parameter_default_removed'       => ClassMethodParameterDefaultRemoved::class,
					'parameter_default_value_changed' => ClassMethodParameterDefaultValueChanged::class,
					'parameter_byref_added'           => MethodParameterByRefAdded::class,
					'parameter_byref_removed'         => MethodParameterByRefRemoved::class,
					'parameter_variadic_added'        => MethodParameterVariadicAdded::class,
					'parameter_variadic_removed'      => MethodParameterVariadicRemoved::class,
				];

				foreach ($changes as $changeType => $class) {
					if ( ! $signatureResult[$changeType]) {
						continue;
					}
					if (is_a($class, ClassMethodOperationUnary::class, true)) {
						$data = new $class($this->context, $this->fileAfter, $contextAfter, $methodAfter);
					} else {
						$data = new $class(
							$this->context,
							$this->fileBefore,
							$contextBefore,
							$methodBefore,
							$this->fileAfter,
							$contextAfter,
							$methodAfter
						);
					}
					$report->add($this->context, $data);
				}

				// Difference in source code
				// Cast to array because interfaces do not have stmts (= null)
				if ( ! Implementation::isSame((array)$methodBefore->stmts, (array)$methodAfter->stmts)) {
					$data = new ClassMethodImplementationChanged(
						$this->context,
						$this->fileBefore,
						$contextBefore,
						$methodBefore,
						$this->fileAfter,
						$contextAfter,
						$methodAfter
					);
					$report->add($this->context, $data);
				}
			}
		}

		// Added methods implies MINOR BUMP
		foreach ($methodsAdded as $method) {
			$methodAfter = $methodsAfterKeyed[strtolower($method)];
			if ($this->isNewMismatchedSupertypeConstructor($methodAfter)) {
				$data = new ConstructorAdded($this->context, $this->fileAfter, $contextAfter, $methodAfter);
			} elseif (isset($this->supertypeMethodsBefore[$method]) && $method !== '__construct') {
				$data = new ClassMethodAddedInSupertype($this->context, $this->fileAfter, $contextAfter, $methodAfter);
			} else {
				$data = new ClassMethodAdded($this->context, $this->fileAfter, $contextAfter, $methodAfter);
			}
			$report->add($this->context, $data);
		}

		return $report;
	}

	/**
	 * Compare the modifiers (visibility, static, final, abstract) of two
	 * versions of the same method and report every difference.
	 *
	 * @param \PHPSemVerChecker\Report\Report  $report
	 * @param \PhpParser\Node\Stmt             $contextAfter
	 * @param \PhpParser\Node\Stmt\ClassMethod $methodBefore
	 * @param \PhpParser\Node\Stmt\ClassMethod $methodAfter
	 * @return void
	 */
	protected function compareMethodModifiers(Report $report, Stmt $contextAfter, ClassMethod $methodBefore, ClassMethod $methodAfter): void
	{
		$visibilityBefore = Visibility::getForContext($methodBefore);
		$visibilityAfter = Visibility::getForContext($methodAfter);
		if ($visibilityBefore !== $visibilityAfter) {
			// Lower rank means more visible (public=0, protected=1, private=2).
			$operation = $visibilityAfter > $visibilityBefore ? MethodVisibilityNarrowed::class : MethodVisibilityWidened::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $methodAfter));
		}

		if ($methodBefore->isStatic() !== $methodAfter->isStatic()) {
			$operation = $methodAfter->isStatic() ? MethodStaticAdded::class : MethodStaticRemoved::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $methodAfter));
		}

		if ($methodBefore->isFinal() !== $methodAfter->isFinal()) {
			$operation = $methodAfter->isFinal() ? MethodFinalAdded::class : MethodFinalRemoved::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $methodAfter));
		}

		if ($methodBefore->isAbstract() !== $methodAfter->isAbstract()) {
			$operation = $methodAfter->isAbstract() ? MethodAbstractAdded::class : MethodAbstractRemoved::class;
			$report->add($this->context, new $operation($this->context, $this->fileAfter, $contextAfter, $methodAfter));
		}
	}

	/**
	 * Compare the return type of two versions of the same method and
	 * report if it was added, removed or changed.
	 *
	 * @param \PHPSemVerChecker\Report\Report  $report
	 * @param \PhpParser\Node\Stmt             $contextBefore
	 * @param \PhpParser\Node\Stmt\ClassMethod $methodBefore
	 * @param \PhpParser\Node\Stmt             $contextAfter
	 * @param \PhpParser\Node\Stmt\ClassMethod $methodAfter
	 * @return void
	 */
	protected function compareMethodReturnType(Report $report, Stmt $contextBefore, ClassMethod $methodBefore, Stmt $contextAfter, ClassMethod $methodAfter): void
	{
		$returnTypeBefore = Type::get($methodBefore->returnType);
		$returnTypeAfter = Type::get($methodAfter->returnType);
		if ($returnTypeBefore === $returnTypeAfter) {
			return;
		}
		if ($returnTypeBefore === null) {
			$operation = new MethodReturnTypeAdded($this->context, $this->fileBefore, $contextBefore, $methodBefore, $this->fileAfter, $contextAfter, $methodAfter);
		} elseif ($returnTypeAfter === null) {
			$operation = new MethodReturnTypeRemoved($this->context, $this->fileBefore, $contextBefore, $methodBefore, $this->fileAfter, $contextAfter, $methodAfter);
		} else {
			$operation = new MethodReturnTypeChanged($this->context, $this->fileBefore, $contextBefore, $methodBefore, $this->fileAfter, $contextAfter, $methodAfter);
		}
		$report->add($this->context, $operation);
	}

	/**
	 * Determine if an added method is a constructor that does not match
	 * the supertype constructor.
	 *
	 * @param \PhpParser\Node\Stmt\ClassMethod $method
	 * @return bool
	 */
	protected function isNewMismatchedSupertypeConstructor(ClassMethod $method): bool
	{
		// This rule only applies to constructors of classes and traits.
		if ($this->context !== 'class' && $this->context !== 'trait') {
			return false;
		}
		if ($method->name->toLowerString() !== '__construct') {
			return false;
		}
		// Only public and protected constructors are covered by this rule.
		if ($method->isPrivate()) {
			return false;
		}
		// Traits have no supertype, so any new trait constructor is
		// considered as not matching a supertype constructor.
		if ($this->context === 'trait') {
			return true;
		}
		$constructorParams = $method->getParams();
		if ($this->supertypeConstructor === null) {
			// Without a supertype constructor, the implicit constructor
			// accepts no argument.
			return count($constructorParams) > 0;
		}
		$signatureResult = Signature::analyze($this->supertypeConstructor->getParams(), $constructorParams);
		foreach ($signatureResult as $changed) {
			if ($changed) {
				return true;
			}
		}
		return false;
	}
}
