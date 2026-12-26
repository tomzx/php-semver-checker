<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class FunctionParameterByRefAdded extends FunctionOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V218';
	/**
	 * @var string
	 */
	protected $reason = 'Function parameter by-ref added.';
}
