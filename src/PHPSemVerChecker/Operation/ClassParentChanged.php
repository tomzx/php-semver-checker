<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassParentChanged extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V213';
	/**
	 * @var string
	 */
	protected $reason = 'Class parent changed.';
}
