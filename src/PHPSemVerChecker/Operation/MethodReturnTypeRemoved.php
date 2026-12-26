<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodReturnTypeRemoved extends ClassMethodOperationDelta
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V140', 'V140', 'V140'],
		'enum'      => ['V140', 'V140', 'V140'],
		'interface' => ['V143'],
		'trait'     => ['V146', 'V146', 'V146'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method return type removed.';
}
