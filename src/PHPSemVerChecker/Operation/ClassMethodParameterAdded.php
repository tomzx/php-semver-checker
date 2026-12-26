<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V010', 'V011', 'V031'],
		'enum'      => ['V010', 'V011', 'V031'],
		'interface' => ['V036'],
		'trait'     => ['V042', 'V043', 'V059'],
	];
	/**
	 * Adding a parameter to a public method breaks external callers
	 * (MAJOR). Adding a parameter to a protected/private method of a
	 * final class only extends its capabilities as no subclass can
	 * exist (MINOR).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V080', 'V021', 'V081'],
		'enum' => ['V080', 'V021', 'V081'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter added.';
}
