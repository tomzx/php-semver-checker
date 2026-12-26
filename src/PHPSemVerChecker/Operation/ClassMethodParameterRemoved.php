<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V082', 'V083', 'V084'],
		'enum'      => ['V082', 'V083', 'V084'],
		'interface' => ['V074'],
		'trait'     => ['V100', 'V101', 'V102'],
	];
	/**
	 * Removing a parameter from a public method breaks external callers
	 * (MAJOR). Removing a parameter from a protected/private method of a
	 * final class can only break internal callers (PATCH).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V118', 'V119', 'V120'],
		'enum' => ['V118', 'V119', 'V120'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter removed.';
}
