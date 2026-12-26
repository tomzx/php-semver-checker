<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionParameterByRefRemoved extends FunctionOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V219';
	/**
	 * @var string
	 */
	protected $reason = 'Function parameter by-ref removed.';
}
