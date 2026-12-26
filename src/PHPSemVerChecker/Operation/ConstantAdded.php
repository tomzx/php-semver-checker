<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ConstantAdded extends ConstantOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V201', 'V202', 'V203'],
		'enum'      => ['V201', 'V202', 'V203'],
		'interface' => ['V210'],
		'trait'     => ['V244', 'V245', 'V246'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Constant added.';
}
