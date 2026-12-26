<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class EnumInterfaceAdded extends EnumOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V240';
	/**
	 * @var string
	 */
	protected $reason = 'Enum interface added.';
}
