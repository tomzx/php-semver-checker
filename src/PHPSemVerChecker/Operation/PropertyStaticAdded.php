<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class PropertyStaticAdded extends PropertyOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V189', 'V189', 'V189'],
		'trait' => ['V191', 'V191', 'V191'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Property static modifier added.';
}
