<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class MethodStaticAdded extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V167', 'V167', 'V167'],
		'enum'      => ['V167', 'V167', 'V167'],
		'interface' => ['V171'],
		'trait'     => ['V169', 'V169', 'V169'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method static modifier added.';
}
