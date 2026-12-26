<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyTypeAdded extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V181', 'V181', 'V181'],
		'trait' => ['V184', 'V184', 'V184'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property type added.';
}
