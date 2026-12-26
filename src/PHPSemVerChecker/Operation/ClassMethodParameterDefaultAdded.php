<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterDefaultAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V091', 'V092', 'V093'],
		'enum'      => ['V091', 'V092', 'V093'],
		'interface' => ['V077'],
		'trait'     => ['V109', 'V110', 'V111'],
	];
	/**
	 * Adding a default value is backward compatible for external
	 * callers (MINOR), as it also is for protected methods of final
	 * classes (V092). Private methods are implementation details and
	 * remain PATCH (V093).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V127', 'V128', 'V129'],
		'enum' => ['V127', 'V128', 'V129'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter default added.';
}
