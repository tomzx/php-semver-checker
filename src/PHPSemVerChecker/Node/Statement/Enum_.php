<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Node\Statement;

use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Enum_ as BaseEnum;

class Enum_
{
	/**
	 * @param \PhpParser\Node\Stmt\Enum_ $enum
	 * @param \PhpParser\Node\Identifier $caseName
	 * @return null|string
	 */
	public static function getFullyQualifiedName(BaseEnum $enum, ?Identifier $caseName = null): ?string
	{
		$name = isset($enum->namespacedName) ? $enum->namespacedName->toString() : $enum->name->toString();
		if ($caseName !== null) {
			return $name . '::' . $caseName->toString();
		}
		return $name;
	}
}
