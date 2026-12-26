<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyDefaultValueChanged extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V187', 'V187', 'V187'],
		'trait' => ['V188', 'V188', 'V188'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property default value changed.';
}
