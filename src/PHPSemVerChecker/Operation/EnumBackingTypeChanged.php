<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumBackingTypeChanged extends EnumOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V239';
	/**
	 * @var string
	 */
	protected $reason = 'Enum backing type changed.';
}
