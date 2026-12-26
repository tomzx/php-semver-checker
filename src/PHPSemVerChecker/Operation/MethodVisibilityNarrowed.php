<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodVisibilityNarrowed extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V148', 'V148', 'V148'],
		'enum'      => ['V148', 'V148', 'V148'],
		'trait'     => ['V161', 'V161', 'V161'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method visibility narrowed.';
}
