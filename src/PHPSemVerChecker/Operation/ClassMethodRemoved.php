<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V006', 'V007', 'V029'],
		'enum'      => ['V006', 'V007', 'V029'],
		'interface' => ['V035'],
		'trait'     => ['V038', 'V039', 'V058'],
	];
	/**
	 * Removing protected/private methods of a final class cannot break
	 * subclasses as none can exist, so those removals are PATCH. The
	 * public method removal level is left unassigned for now.
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => [null, 'V022', null],
		'enum' => [null, 'V022', null],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method has been removed.';
}
