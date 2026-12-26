<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumCaseRemoved extends EnumCaseOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V237';
	/**
	 * @var string
	 */
	protected $reason = 'Enum case removed.';
}
