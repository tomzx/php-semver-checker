<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt\Enum_;
use PHPSemVerChecker\Node\Statement\Enum_ as PEnum;

abstract class EnumOperationUnary extends Operation
{
	/**
	 * @var string
	 */
	protected $file;
	/**
	 * @var \PhpParser\Node\Stmt\Enum_
	 */
	protected $enum;

	/**
	 * @param string|null                 $file
	 * @param \PhpParser\Node\Stmt\Enum_  $enum
	 */
	public function __construct(?string $file, Enum_ $enum)
	{
		$this->file = $file;
		$this->enum = $enum;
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
		return $this->enum->getLine();
	}

	/**
	 * @return string
	 */
	public function getTarget(): string
	{
		return PEnum::getFullyQualifiedName($this->enum);
	}
}
