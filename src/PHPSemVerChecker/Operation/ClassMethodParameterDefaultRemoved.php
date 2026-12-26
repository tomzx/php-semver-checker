<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterDefaultRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V094', 'V095', 'V096'],
		'enum'      => ['V094', 'V095', 'V096'],
		'interface' => ['V078'],
		'trait'     => ['V112', 'V113', 'V114'],
	];
	/**
	 * Removing a default value from a public method breaks external
	 * callers (MAJOR). Removing a default value from a protected or
	 * private method of a final class can only break internal callers
	 * (PATCH).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V130', 'V131', 'V132'],
		'enum' => ['V130', 'V131', 'V132'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter default removed.';
}
