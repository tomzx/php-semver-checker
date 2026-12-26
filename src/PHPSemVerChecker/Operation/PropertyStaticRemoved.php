<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyStaticRemoved extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V190', 'V190', 'V190'],
		'trait' => ['V192', 'V192', 'V192'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property static modifier removed.';
}
