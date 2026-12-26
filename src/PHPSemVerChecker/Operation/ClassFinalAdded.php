<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassFinalAdded extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V195';
	/**
	 * @var string
	 */
	protected $reason = 'Class final modifier added.';
}
