<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodAbstractRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V178', 'V178', 'V178'],
		'enum'      => ['V178', 'V178', 'V178'],
		'trait'     => ['V180', 'V180', 'V180'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method abstract modifier removed.';
}
