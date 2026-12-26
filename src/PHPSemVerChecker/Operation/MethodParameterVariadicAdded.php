<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodParameterVariadicAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V228', 'V228', 'V228'],
		'enum'      => ['V228', 'V228', 'V228'],
		'interface' => ['V230'],
		'trait'     => ['V232', 'V232', 'V232'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter variadic added.';
}
