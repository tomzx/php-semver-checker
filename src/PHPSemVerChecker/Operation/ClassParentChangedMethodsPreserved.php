<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassParentChangedMethodsPreserved extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V267';
	/**
	 * @var string
	 */
	protected $reason = 'Class parent changed with all methods preserved.';
}
