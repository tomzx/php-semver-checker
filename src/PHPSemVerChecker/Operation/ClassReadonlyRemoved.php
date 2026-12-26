<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassReadonlyRemoved extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V200';
	/**
	 * @var string
	 */
	protected $reason = 'Class readonly modifier removed.';
}
