<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterTypingAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V085', 'V086', 'V087'],
		'enum'      => ['V085', 'V086', 'V087'],
		'interface' => ['V075'],
		'trait'     => ['V103', 'V104', 'V105'],
	];
	/**
	 * Adding typing to a public method breaks external callers passing
	 * other types (MAJOR). Adding typing to a protected/private method
	 * of a final class can only break internal callers (PATCH).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V121', 'V122', 'V123'],
		'enum' => ['V121', 'V122', 'V123'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter typing added.';
}
