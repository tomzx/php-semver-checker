<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PHPSemVerChecker\Node\Statement\ClassMethod as PClassMethod;

abstract class ClassMethodOperationUnary extends Operation
{
	/**
	 * @var array
	 */
	protected $finalCode = [];
	/**
	 * @var string
	 */
	protected $context;
	/**
	 * @var int
	 */
	protected $visibility;
	/**
	 * @var string
	 */
	protected $file;
	/**
	 * @var \PhpParser\Node\Stmt
	 */
	protected $contextValue;
	/**
	 * @var \PhpParser\Node\Stmt\ClassMethod
	 */
	protected $classMethod;

	/**
	 * @param string                           $context
	 * @param string|null                      $file
	 * @param \PhpParser\Node\Stmt             $contextValue
	 * @param \PhpParser\Node\Stmt\ClassMethod $classMethod
	 */
	public function __construct(string $context, ?string $file, Stmt $contextValue, ClassMethod $classMethod)
	{
		$this->context = $context;
		$this->visibility = $this->getVisibility($classMethod);
		$this->file = $file;
		$this->contextValue = $contextValue;
		$this->classMethod = $classMethod;
	}

	/**
	 * @return string
	 */
	public function getLocation(): string
	{
		return $this->file;
	}

	/**
	 * @return int
	 */
	public function getLine(): int
	{
		return $this->classMethod->getLine();
	}

	/**
	 * @return string
	 */
	public function getTarget(): string
	{
		return PClassMethod::getFullyQualifiedName($this->contextValue, $this->classMethod);
	}

	/**
	 * @return string
	 */
	public function getCode(): string
	{
		$visibility = Visibility::get($this->visibility);
		if ($this->isInFinalContext() && isset($this->finalCode[$this->context][$visibility])) {
			return $this->finalCode[$this->context][$visibility];
		}
		return $this->code[$this->context][$visibility];
	}

	/**
	 * @return bool
	 */
	public function isInFinalContext(): bool
	{
		if ($this->contextValue instanceof Enum_) {
			return $this->classMethod->name->toLowerString() !== '__construct';
		}

		return $this->contextValue instanceof Class_
			&& $this->contextValue->isFinal()
			&& $this->classMethod->name->toLowerString() !== '__construct';
	}

	/**
	 * @return string
	 */
	public function getReason(): string
	{
		return '[' . Visibility::toString($this->visibility) . '] ' . $this->reason;
	}

	/**
	 * @param mixed $context
	 * @return int
	 */
	protected function getVisibility($context): int
	{
		return Visibility::getForContext($context);
	}
}
