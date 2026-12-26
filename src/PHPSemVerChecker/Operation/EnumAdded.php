<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumAdded extends EnumOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V234';
	/**
	 * @var string
	 */
	protected $reason = 'Enum was added.';
}
