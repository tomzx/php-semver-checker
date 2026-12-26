<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Registry\Registry;

class SupertypeResolver
{
	/**
	 * Return the lowercase names of methods declared by supertypes of a
	 * class, interface, trait, or enum.
	 *
	 * @return array<string, bool>
	 */
	public static function getSupertypeMethodNames(Registry $registry, Stmt $context): array
	{
		$methods = [];
		$visited = [];

		if ($context instanceof Class_) {
			self::collectClassSupertypeMethods($registry, $context, $methods, $visited);
		} elseif ($context instanceof Interface_) {
			foreach ($context->extends as $parent) {
				self::collectInterfaceMethodsByName($registry, $parent->toString(), $methods, $visited);
			}
		} elseif ($context instanceof Trait_) {
			self::collectTraitUseMethods($registry, $context, $methods, $visited, false);
		} elseif ($context instanceof Enum_) {
			foreach ($context->implements as $interface) {
				self::collectInterfaceMethodsByName($registry, $interface->toString(), $methods, $visited);
			}
			self::collectTraitUseMethods($registry, $context, $methods, $visited, false);
		}

		return $methods;
	}

	/**
	 * Return the lowercase names of concrete public/protected methods
	 * available through the parent class chain of the given class.
	 *
	 * Returns null when the parent hierarchy cannot be completely
	 * resolved from the scanned code.
	 *
	 * @return array<string, bool>|null
	 */
	public static function getParentChainMethodNames(Registry $registry, Class_ $class): ?array
	{
		$methods = [];
		$visited = [];
		$parentName = $class->extends !== null ? $class->extends->toString() : null;

		while ($parentName !== null) {
			$key = strtolower($parentName);
			if (isset($visited[$key])) {
				return null;
			}
			$visited[$key] = true;

			$parent = self::findNode($registry, 'class', $parentName);
			if ($parent === null) {
				return null;
			}

			if ( ! self::collectConcreteClassMethods($registry, $parent, $methods, $visited)) {
				return null;
			}
			$parentName = $parent->extends !== null ? $parent->extends->toString() : null;
		}

		return $methods;
	}

	/**
	 * Return the lowercase names of concrete public/protected methods
	 * defined on the class, its used traits, or its resolved parent chain.
	 *
	 * @return array<string, bool>
	 */
	public static function getConcreteMethodNames(Registry $registry, Class_ $class): array
	{
		$methods = [];
		$visited = [];
		self::collectConcreteClassMethods($registry, $class, $methods, $visited);

		$parentName = $class->extends !== null ? $class->extends->toString() : null;
		while ($parentName !== null) {
			$key = strtolower($parentName);
			if (isset($visited[$key])) {
				break;
			}
			$visited[$key] = true;
			$parent = self::findNode($registry, 'class', $parentName);
			if ($parent === null) {
				break;
			}
			self::collectConcreteClassMethods($registry, $parent, $methods, $visited);
			$parentName = $parent->extends !== null ? $parent->extends->toString() : null;
		}

		return $methods;
	}

	/**
	 * @param array<string, bool> $methods
	 * @param array<string, bool> $visited
	 */
	private static function collectClassSupertypeMethods(Registry $registry, Class_ $class, array &$methods, array &$visited): void
	{
		$parentName = $class->extends !== null ? $class->extends->toString() : null;
		while ($parentName !== null) {
			$key = 'class:'.strtolower($parentName);
			if (isset($visited[$key])) {
				break;
			}
			$visited[$key] = true;

			$parent = self::findNode($registry, 'class', $parentName);
			if ($parent === null) {
				break;
			}

			self::collectDeclaredMethods($parent, $methods, true);
			foreach ($parent->implements as $interface) {
				self::collectInterfaceMethodsByName($registry, $interface->toString(), $methods, $visited);
			}
			self::collectTraitUseMethods($registry, $parent, $methods, $visited, true);
			$parentName = $parent->extends !== null ? $parent->extends->toString() : null;
		}

		foreach ($class->implements as $interface) {
			self::collectInterfaceMethodsByName($registry, $interface->toString(), $methods, $visited);
		}
		self::collectTraitUseMethods($registry, $class, $methods, $visited, true);
	}

	/**
	 * @param array<string, bool> $methods
	 * @param array<string, bool> $visited
	 */
	private static function collectInterfaceMethodsByName(Registry $registry, string $name, array &$methods, array &$visited): void
	{
		$key = 'interface:'.strtolower($name);
		if (isset($visited[$key])) {
			return;
		}
		$visited[$key] = true;

		$interface = self::findNode($registry, 'interface', $name);
		if ($interface === null) {
			return;
		}

		self::collectDeclaredMethods($interface, $methods, true);
		foreach ($interface->extends as $parent) {
			self::collectInterfaceMethodsByName($registry, $parent->toString(), $methods, $visited);
		}
	}

	/**
	 * @param array<string, bool> $methods
	 * @param array<string, bool> $visited
	 */
	private static function collectTraitUseMethods(Registry $registry, Stmt $node, array &$methods, array &$visited, bool $excludePrivate): bool
	{
		if ( ! method_exists($node, 'getTraitUses')) {
			return true;
		}

		$complete = true;
		foreach ($node->getTraitUses() as $traitUse) {
			foreach ($traitUse->traits as $traitName) {
				$name = $traitName->toString();
				$key = 'trait:'.strtolower($name);
				if (isset($visited[$key])) {
					continue;
				}
				$visited[$key] = true;

				$trait = self::findNode($registry, 'trait', $name);
				if ($trait === null) {
					$complete = false;
					continue;
				}
				self::collectDeclaredMethods($trait, $methods, $excludePrivate);
				if ( ! self::collectTraitUseMethods($registry, $trait, $methods, $visited, $excludePrivate)) {
					$complete = false;
				}
			}
		}
		return $complete;
	}

	/**
	 * @param array<string, bool> $methods
	 * @param array<string, bool> $visited
	 */
	private static function collectConcreteClassMethods(Registry $registry, Class_ $class, array &$methods, array &$visited): bool
	{
		self::collectDeclaredMethods($class, $methods, true);
		return self::collectTraitUseMethods($registry, $class, $methods, $visited, true);
	}

	/**
	 * @param array<string, bool> $methods
	 */
	private static function collectDeclaredMethods(Stmt $node, array &$methods, bool $excludePrivate): void
	{
		if (InternalFilter::isInternal($node) || ! method_exists($node, 'getMethods')) {
			return;
		}
		foreach ($node->getMethods() as $method) {
			if ($excludePrivate && $method->isPrivate()) {
				continue;
			}
			if (InternalFilter::isInternal($method)) {
				continue;
			}
			$methods[$method->name->toLowerString()] = true;
		}
	}

	private static function findNode(Registry $registry, string $context, string $name): ?Stmt
	{
		$name = ltrim($name, '\\');
		if (isset($registry->data[$context][$name])) {
			return $registry->data[$context][$name];
		}
		$lowerName = strtolower($name);
		foreach ($registry->data[$context] as $nodeName => $node) {
			if (strtolower(ltrim($nodeName, '\\')) === $lowerName) {
				return $node;
			}
		}
		return null;
	}
}
