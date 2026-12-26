<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassInterfaceRemoved extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V214';
	/**
	 * @var string
	 */
	protected $reason = 'Class interface removed.';
}
