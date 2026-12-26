<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class InterfaceParentRemoved extends InterfaceOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V217';
	/**
	 * @var string
	 */
	protected $reason = 'Interface parent removed.';
}
