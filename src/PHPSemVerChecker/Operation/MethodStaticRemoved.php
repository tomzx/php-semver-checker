<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodStaticRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V168', 'V168', 'V168'],
		'enum'      => ['V168', 'V168', 'V168'],
		'interface' => ['V172'],
		'trait'     => ['V170', 'V170', 'V170'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method static modifier removed.';
}
