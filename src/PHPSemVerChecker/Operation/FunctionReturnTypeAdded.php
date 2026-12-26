<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionReturnTypeAdded extends FunctionOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V136';
	/**
	 * @var string
	 */
	protected $reason = 'Function return type added.';
}
