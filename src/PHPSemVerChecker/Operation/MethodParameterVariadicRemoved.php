<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodParameterVariadicRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V229', 'V229', 'V229'],
		'enum'      => ['V229', 'V229', 'V229'],
		'interface' => ['V231'],
		'trait'     => ['V233', 'V233', 'V233'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter variadic removed.';
}
