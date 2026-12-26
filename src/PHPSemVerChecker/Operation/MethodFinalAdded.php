<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodFinalAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V173', 'V173', 'V173'],
		'enum'      => ['V173', 'V173', 'V173'],
		'trait'     => ['V175', 'V175', 'V175'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method final modifier added.';
}
