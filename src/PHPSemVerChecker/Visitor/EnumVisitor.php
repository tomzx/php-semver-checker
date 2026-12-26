<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Visitor;

use PhpParser\Node;
use PhpParser\Node\Stmt\Enum_ as BaseEnum;

class EnumVisitor extends VisitorAbstract
{
	/**
	 * @param \PhpParser\Node $node
	 */
	public function leaveNode(Node $node)
	{
		if ($node instanceof BaseEnum) {
			// Anonymous enum (not possible, but kept for consistency)
			if (!$node->name) {
				return;
			}

			$this->registry->addEnum($node);
		}
	}
}
