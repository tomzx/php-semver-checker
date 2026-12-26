<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Filter;

use PhpParser\Node;

class InternalFilter
{
	/**
	 * Determine whether a node is marked with the PHPDoc @internal tag.
	 *
	 * @param \PhpParser\Node $node
	 * @return bool
	 */
	public static function isInternal(Node $node): bool
	{
		$docComment = $node->getDocComment();
		if ($docComment === null) {
			return false;
		}
		return preg_match('/(?<![A-Za-z0-9_-])@internal(?![A-Za-z0-9_-])/i', $docComment->getText()) === 1;
	}

	/**
	 * Remove nodes marked with the PHPDoc @internal tag.
	 *
	 * @param array $nodes
	 * @return array
	 */
	public static function filter(array $nodes): array
	{
		return array_filter($nodes, static fn (Node $node): bool => ! self::isInternal($node));
	}
}
