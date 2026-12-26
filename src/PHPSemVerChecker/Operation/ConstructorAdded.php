<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstructorAdded extends ClassMethodOperationUnary
{
	/**
	 * Adding a constructor that does not match the supertype constructor
	 * changes how the class or the classes using the trait can be
	 * instantiated. Private constructors are not covered by this rule.
	 *
	 * @var array
	 */
	protected $code = [
		'class' => ['V012', 'V013', null],
		'enum' => ['V012', 'V013', null],
		'trait' => ['V044', 'V045', null],
	];
	/**
	 * @var string
	 */
	protected $reason = 'New constructor (does not match supertype).';
}
