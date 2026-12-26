<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassFinalRemoved extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V196';
	/**
	 * @var string
	 */
	protected $reason = 'Class final modifier removed.';
}
