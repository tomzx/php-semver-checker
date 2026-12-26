<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumCaseValueChanged extends EnumCaseOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V238';
	/**
	 * @var string
	 */
	protected $reason = 'Enum case value changed.';
}
