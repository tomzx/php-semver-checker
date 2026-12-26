<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyReadonlyAdded extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V193', 'V193', 'V193'],
		'trait' => ['V194', 'V194', 'V194'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property readonly modifier added.';
}
