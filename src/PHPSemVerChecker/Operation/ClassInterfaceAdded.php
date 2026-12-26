<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassInterfaceAdded extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V215';
	/**
	 * @var string
	 */
	protected $reason = 'Class interface added.';
}
