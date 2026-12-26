<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionParameterVariadicAdded extends FunctionOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V226';
	/**
	 * @var string
	 */
	protected $reason = 'Function parameter variadic added.';
}
