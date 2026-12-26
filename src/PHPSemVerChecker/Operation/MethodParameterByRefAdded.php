<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodParameterByRefAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V220', 'V220', 'V220'],
		'enum'      => ['V220', 'V220', 'V220'],
		'interface' => ['V222'],
		'trait'     => ['V224', 'V224', 'V224'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter by-ref added.';
}
