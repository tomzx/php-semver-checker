<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodParameterByRefRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V221', 'V221', 'V221'],
		'enum'      => ['V221', 'V221', 'V221'],
		'interface' => ['V223'],
		'trait'     => ['V225', 'V225', 'V225'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter by-ref removed.';
}
