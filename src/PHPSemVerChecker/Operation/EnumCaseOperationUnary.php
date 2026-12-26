<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use PHPSemVerChecker\Node\Statement\Enum_ as PEnum;

abstract class EnumCaseOperationUnary extends EnumOperationUnary
{
	/**
	 * @var \PhpParser\Node\Stmt\EnumCase
	 */
	protected $enumCase;

	/**
	 * @param string|null                  $file
	 * @param \PhpParser\Node\Stmt\Enum_   $enum
	 * @param \PhpParser\Node\Stmt\EnumCase $enumCase
	 */
	public function __construct(?string $file, Enum_ $enum, EnumCase $enumCase)
	{
		parent::__construct($file, $enum);
		$this->enumCase = $enumCase;
	}

	/**
	 * @return string
	 */
	public function getTarget(): string
	{
		return PEnum::getFullyQualifiedName($this->enum, $this->enumCase->name);
	}
}
