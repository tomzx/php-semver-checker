<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyVisibilityWidened extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V164', 'V164', 'V164'],
		'trait' => ['V166', 'V166', 'V166'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property visibility widened.';
}
