<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumRemoved extends EnumOperationUnary
{
	/**
	 * @var string
	 */
	protected $code = 'V235';
	/**
	 * @var string
	 */
	protected $reason = 'Enum was removed.';
}
