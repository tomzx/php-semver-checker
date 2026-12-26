<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Comparator;

class Node
{
	/**
	 * @param \PhpParser\Node $nodeA
	 * @param \PhpParser\Node $nodeB
	 * @return bool
	 */
	public static function isEqual(\PhpParser\Node $nodeA, \PhpParser\Node $nodeB): bool
	{
		if ($nodeA->getType() !== $nodeB->getType()) {
			return false;
		}

		$subNodesA = $nodeA->getSubNodeNames();
		$subNodesB = $nodeB->getSubNodeNames();
		if ($subNodesA !== $subNodesB) {
			return false;
		}

		foreach ($subNodesA as $key) {
			if ( ! self::valuesAreEqual($nodeA->$key, $nodeB->$key)) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param mixed $valueA
	 * @param mixed $valueB
	 * @return bool
	 */
	protected static function valuesAreEqual($valueA, $valueB): bool
	{
		if ($valueA instanceof \PhpParser\Node && $valueB instanceof \PhpParser\Node) {
			return self::isEqual($valueA, $valueB);
		}

		if (is_array($valueA) && is_array($valueB)) {
			if (count($valueA) !== count($valueB)) {
				return false;
			}

			foreach ($valueA as $key => $itemA) {
				if ( ! array_key_exists($key, $valueB) || ! self::valuesAreEqual($itemA, $valueB[$key])) {
					return false;
				}
			}

			return true;
		}

		return $valueA === $valueB;
	}
}
