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
		'enum'  => ['V208', 'V208', 'V208'],
		'trait' => ['V251', 'V251', 'V251'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant visibility narrowed.';
}
