<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstantValueChanged extends ConstantOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V207', 'V207', 'V207'],
		'interface' => ['V212'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant value changed.';
}
