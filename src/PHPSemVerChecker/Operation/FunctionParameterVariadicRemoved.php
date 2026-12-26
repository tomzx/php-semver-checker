<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionParameterVariadicRemoved extends FunctionOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V227';
	/**
	 * @var string
	 */
	protected $reason = 'Function parameter variadic removed.';
}
