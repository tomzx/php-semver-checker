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
		'interface' => ['V211'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant removed.';
}
