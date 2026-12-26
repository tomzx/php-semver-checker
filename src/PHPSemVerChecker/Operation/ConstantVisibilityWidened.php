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
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant visibility widened.';
}
