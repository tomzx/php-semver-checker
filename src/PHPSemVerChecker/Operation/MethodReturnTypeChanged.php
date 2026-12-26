<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodReturnTypeChanged extends ClassMethodOperationDelta
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V141', 'V141', 'V141'],
		'enum'      => ['V141', 'V141', 'V141'],
		'interface' => ['V144'],
		'trait'     => ['V147', 'V147', 'V147'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method return type changed.';
}
