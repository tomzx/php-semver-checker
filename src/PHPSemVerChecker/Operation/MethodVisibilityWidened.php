<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodVisibilityWidened extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V149', 'V149', 'V149'],
		'enum'      => ['V149', 'V149', 'V149'],
		'trait'     => ['V162', 'V162', 'V162'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method visibility widened.';
}
