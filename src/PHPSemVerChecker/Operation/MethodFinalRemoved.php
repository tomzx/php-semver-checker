<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodFinalRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V174', 'V174', 'V174'],
		'enum'      => ['V174', 'V174', 'V174'],
		'trait'     => ['V176', 'V176', 'V176'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method final modifier removed.';
}
