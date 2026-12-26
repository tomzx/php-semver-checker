<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodReturnTypeAdded extends ClassMethodOperationDelta
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V139', 'V139', 'V139'],
		'enum'      => ['V139', 'V139', 'V139'],
		'interface' => ['V142'],
		'trait'     => ['V145', 'V145', 'V145'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method return type added.';
}
