<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassReadonlyAdded extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V199';
	/**
	 * @var string
	 */
	protected $reason = 'Class readonly modifier added.';
}
