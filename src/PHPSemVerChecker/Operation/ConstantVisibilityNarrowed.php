<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstantVisibilityNarrowed extends ConstantOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class' => ['V208', 'V208', 'V208'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant visibility narrowed.';
}
