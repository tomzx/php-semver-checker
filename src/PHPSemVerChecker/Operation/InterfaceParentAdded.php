<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class InterfaceParentAdded extends InterfaceOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V216';
	/**
	 * @var string
	 */
	protected $reason = 'Interface parent added.';
}
