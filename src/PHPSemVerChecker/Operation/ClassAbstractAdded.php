<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

class ClassAbstractAdded extends ClassOperationDelta
{
	/**
	 * @var string
	 */
	protected $code = 'V197';
	/**
	 * @var string
	 */
	protected $reason = 'Class abstract modifier added.';
}
