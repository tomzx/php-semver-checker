<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V015', 'V016', 'V028'],
		'enum'      => ['V015', 'V016', 'V028'],
		'interface' => ['V034'],
		'trait'     => ['V047', 'V048', 'V057'],
	];
	/**
	 * Final class methods cannot be overridden, so adding new methods
	 * cannot break subclasses. Public methods are still part of the API
	 * (MINOR) while protected/private methods are implementation details
	 * (PATCH).
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V017', 'V018', 'V030'],
		'enum' => ['V017', 'V018', 'V030'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method has been added.';
}
