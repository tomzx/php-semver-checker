<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstantVisibilityWidened extends ConstantOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V209', 'V209', 'V209'],
		'enum'  => ['V209', 'V209', 'V209'],
		'trait' => ['V252', 'V252', 'V252'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant visibility widened.';
}
