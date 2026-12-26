<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassAbstractRemoved extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V198';
	/**
	 * @var string
	 */
	protected $reason = 'Class abstract modifier removed.';
}
