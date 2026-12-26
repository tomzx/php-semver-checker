<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodAddedInSupertype extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V253', 'V254', 'V255'],
		'interface' => ['V259'],
		'trait'     => ['V261', 'V262', 'V263'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method has been added (exists in supertype).';
}
