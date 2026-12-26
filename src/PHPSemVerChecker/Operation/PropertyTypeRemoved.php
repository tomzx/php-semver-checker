<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyTypeRemoved extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V182', 'V182', 'V182'],
		'trait' => ['V185', 'V185', 'V185'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property type removed.';
}
