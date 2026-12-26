<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstantRemoved extends ConstantOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V204', 'V205', 'V206'],
		'enum'      => ['V204', 'V205', 'V206'],
		'interface' => ['V211'],
		'trait'     => ['V247', 'V248', 'V249'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant removed.';
}
