<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionReturnTypeChanged extends FunctionOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V138';
	/**
	 * @var string
	 */
	protected $reason = 'Function return type changed.';
}
