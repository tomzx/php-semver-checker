<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumCaseAdded extends EnumCaseOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V236';
	/**
	 * @var string
	 */
	protected $reason = 'Enum case added.';
}
