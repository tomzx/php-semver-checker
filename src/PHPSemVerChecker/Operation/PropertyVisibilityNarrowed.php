<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyVisibilityNarrowed extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V163', 'V163', 'V163'],
		'trait' => ['V165', 'V165', 'V165'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property visibility narrowed.';
}
