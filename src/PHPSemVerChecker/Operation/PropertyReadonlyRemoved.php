<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyReadonlyRemoved extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V242', 'V242', 'V242'],
		'trait' => ['V243', 'V243', 'V243'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property readonly modifier removed.';
}
