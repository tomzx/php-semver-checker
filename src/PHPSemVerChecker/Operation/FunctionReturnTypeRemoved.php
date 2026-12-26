<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionReturnTypeRemoved extends FunctionOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V137';
	/**
	 * @var string
	 */
	protected $reason = 'Function return type removed.';
}
