<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterDefaultValueChanged extends ClassMethodOperationDelta
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V097', 'V098', 'V099'],
		'enum'      => ['V097', 'V098', 'V099'],
		'interface' => ['V079'],
		'trait'     => ['V115', 'V116', 'V117'],
	];
	/**
	 * Changing the default value of a public method parameter only
	 * affects callers relying on the default, which for a final class
	 * cannot be overridden, so it is a MINOR behavior change (V073).
	 * For protected/private methods it is PATCH.
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V133', 'V134', 'V135'],
		'enum' => ['V133', 'V134', 'V135'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter default value changed.';
}
