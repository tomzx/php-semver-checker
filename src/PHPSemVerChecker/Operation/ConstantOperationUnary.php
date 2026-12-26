<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Operation;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassConst;

class ConstantOperationUnary extends ConstantOperation
{
	/**
	 * @var string
	 */
	protected $file;
	/**
	 * @var \PhpParser\Node\Stmt
	 */
	protected $contextNode;
	/**
	 * @var \PhpParser\Node\Stmt\ClassConst
	 */
	protected $const;
	/**
	 * @var string
	 */
	protected $name;

	/**
	 * @param string                           $context
	 * @param string|null                      $file
	 * @param \PhpParser\Node\Stmt             $contextNode
	 * @param \PhpParser\Node\Stmt\ClassConst  $const
	 * @param string                           $name
	 */
	public function __construct(string $context, ?string $file, Stmt $contextNode, ClassConst $const, string $name)
	{
		$this->context = $context;
		$this->visibility = Visibility::getForContext($const);
		$this->file = $file;
		$this->contextNode = $contextNode;
		$this->const = $const;
		$this->name = $name;
	}

	/**
	 * @return string
	 */
	public function getLocation(): string
	{
		return $this->file;
	}

	/**
	 * @return int
	 */
	public function getLine(): int
	{
		return $this->const->getLine();
	}

	/**
	 * @return string
	 */
	public function getTarget(): string
	{
		return $this->getQualifiedName($this->contextNode, $this->name);
	}
}
