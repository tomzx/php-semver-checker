<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt\Enum_;
use PHPSemVerChecker\Node\Statement\Enum_ as PEnum;

abstract class EnumOperationDelta extends Operation
{
	/**
	 * @var string
	 */
	protected $fileBefore;
	/**
	 * @var \PhpParser\Node\Stmt\Enum_
	 */
	protected $enumBefore;
	/**
	 * @var string
	 */
	protected $fileAfter;
	/**
	 * @var \PhpParser\Node\Stmt\Enum_
	 */
	protected $enumAfter;

	/**
	 * @param string|null                 $fileBefore
	 * @param \PhpParser\Node\Stmt\Enum_  $enumBefore
	 * @param string|null                 $fileAfter
	 * @param \PhpParser\Node\Stmt\Enum_  $enumAfter
	 */
	public function __construct(?string $fileBefore, Enum_ $enumBefore, ?string $fileAfter, Enum_ $enumAfter)
	{
		$this->fileBefore = $fileBefore;
		$this->enumBefore = $enumBefore;
		$this->fileAfter = $fileAfter;
		$this->enumAfter = $enumAfter;
	}

	/**
	 * @return string
	 */
	public function getLocation(): string
	{
		return $this->fileAfter;
	}

	/**
	 * @return int
	 */
	public function getLine(): int
	{
		return $this->enumAfter->getLine();
	}

	/**
	 * @return string
	 */
	public function getTarget(): string
	{
		return PEnum::getFullyQualifiedName($this->enumAfter);
	}
}
