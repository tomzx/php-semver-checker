<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassConst;
use PHPSemVerChecker\Node\Statement\Class_ as PClass;
use PHPSemVerChecker\Node\Statement\Enum_ as PEnum;
use PHPSemVerChecker\Node\Statement\Interface_ as PInterface;
use PHPSemVerChecker\Node\Statement\Trait_ as PTrait;

abstract class ConstantOperation extends Operation
{
	/**
	 * @var string
	 */
	protected $context;
	/**
	 * @var int
	 */
	protected $visibility;

	/**
	 * @return string
	 */
	public function getCode(): string
	{
		return $this->code[$this->context][Visibility::get($this->visibility)];
	}

	/**
	 * @return string
	 */
	public function getReason(): string
	{
		return '[' . Visibility::toString($this->visibility) . '] ' . $this->reason;
	}

	/**
	 * @param \PhpParser\Node\Stmt $contextNode
	 * @param string               $name
	 * @return string
	 */
	protected function getQualifiedName(Stmt $contextNode, string $name): string
	{
		if ($contextNode instanceof \PhpParser\Node\Stmt\Interface_) {
			$fullyQualifiedName = PInterface::getFullyQualifiedName($contextNode);
		} elseif ($contextNode instanceof \PhpParser\Node\Stmt\Enum_) {
			$fullyQualifiedName = PEnum::getFullyQualifiedName($contextNode);
		} elseif ($contextNode instanceof \PhpParser\Node\Stmt\Trait_) {
			$fullyQualifiedName = PTrait::getFullyQualifiedName($contextNode);
		} else {
			$fullyQualifiedName = PClass::getFullyQualifiedName($contextNode);
		}
		return $fullyQualifiedName . '::' . $name;
	}
}
