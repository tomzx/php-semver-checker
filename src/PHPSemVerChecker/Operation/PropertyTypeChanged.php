<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyTypeChanged extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V183', 'V183', 'V183'],
		'trait' => ['V186', 'V186', 'V186'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property type changed.';
}
