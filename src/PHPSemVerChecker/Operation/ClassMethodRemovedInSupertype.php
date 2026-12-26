<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodRemovedInSupertype extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V256', 'V257', 'V258'],
		'interface' => ['V260'],
		'trait'     => ['V264', 'V265', 'V266'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method has been removed (exists in supertype).';
}
