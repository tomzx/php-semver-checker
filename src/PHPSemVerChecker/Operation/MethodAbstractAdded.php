<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodAbstractAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V177', 'V177', 'V177'],
		'enum'      => ['V177', 'V177', 'V177'],
		'trait'     => ['V179', 'V179', 'V179'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method abstract modifier added.';
}
