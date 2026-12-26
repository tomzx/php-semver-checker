<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumInterfaceRemoved extends EnumOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V241';
	/**
	 * @var string
	 */
	protected $reason = 'Enum interface removed.';
}
