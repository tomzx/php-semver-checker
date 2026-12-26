<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassMethodParameterTypingRemoved extends ClassMethodOperationUnary
{
	/**
	 * @var array
	 */
	protected $code = [
		'class'     => ['V088', 'V089', 'V090'],
		'enum'      => ['V088', 'V089', 'V090'],
		'interface' => ['V076'],
		'trait'     => ['V106', 'V107', 'V108'],
	];
	/**
	 * Removing typing from a public method of a non-final class is
	 * MAJOR as it makes existing subclass overrides incompatible. As a
	 * final class cannot be extended, removing typing is a MINOR
	 * loosening (V070). For protected/private methods it is PATCH.
	 *
	 * @var array
	 */
	protected $finalCode = [
		'class' => ['V124', 'V125', 'V126'],
		'enum' => ['V124', 'V125', 'V126'],
	];
	/**
	 * @var string
	 */
	protected $reason = 'Method parameter typing removed.';
}
