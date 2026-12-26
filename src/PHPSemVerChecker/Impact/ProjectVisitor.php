<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Impact;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\VarLikeIdentifier;
use PhpParser\NodeVisitorAbstract;

class ProjectVisitor extends NodeVisitorAbstract
{
	/**
	 * @var ProjectIndex
	 */
	private $index;
	/**
	 * @var string[]
	 */
	private $classStack = [];

	public function __construct(ProjectIndex $index)
	{
		$this->index = $index;
	}

	public function enterNode(Node $node)
	{
		if ($node instanceof ClassLike) {
			$this->recordClassLike($node);
			$name = $this->className($node);
			if ($name !== null) {
				$this->classStack[] = $name;
			}
		}

		if ($node instanceof FunctionLike) {
			foreach ($node->getParams() as $param) {
				$this->recordType($param->type);
				if ($param->default !== null) {
					$this->recordExpression($param->default);
				}
			}
			$this->recordType($node->getReturnType());
		}

		if ($node instanceof Function_ && isset($node->namespacedName)) {
			$this->index->functions[strtolower($node->namespacedName->toString())] = true;
		}

		if ($node instanceof Node\Expr\New_ && $node->class instanceof Name) {
			$class = $this->normalizeName($node->class->toString());
			$this->index->typeReferences[$class] = true;
			$this->index->instantiations[$class] = true;
		}

		if ($node instanceof Node\Expr\StaticCall && $node->class instanceof Name && $node->name instanceof Identifier) {
			$class = $this->resolveClassName($node->class->toString());
			if ($class !== null) {
				$this->index->typeReferences[$class] = true;
				$this->index->staticCalls[$class][$node->name->toLowerString()] = true;
				$this->index->methodCalls[$node->name->toLowerString()] = true;
			}
		}

		if ($node instanceof Expr\MethodCall && $node->name instanceof Identifier) {
			$method = $node->name->toLowerString();
			$this->index->methodCalls[$method] = true;
			if ($node->var instanceof Expr\Variable && $node->var->name === 'this' && $this->classStack !== []) {
				$this->index->thisMethodCalls[end($this->classStack)][$method] = true;
			}
		}

		if ($node instanceof Expr\PropertyFetch && $node->name instanceof Identifier) {
			$property = $node->name->toLowerString();
			$this->index->propertyFetches[$property] = true;
			if ($node->var instanceof Expr\Variable && $node->var->name === 'this' && $this->classStack !== []) {
				$this->index->thisPropertyAccesses[end($this->classStack)][$property] = true;
			}
		}

		if ($node instanceof Expr\StaticPropertyFetch && $node->class instanceof Name && ($node->name instanceof VarLikeIdentifier || $node->name instanceof Identifier)) {
			$class = $this->normalizeName($node->class->toString());
			$property = $node->name->toLowerString();
			$this->index->typeReferences[$class] = true;
			$this->index->propertyFetches[$property] = true;
			$this->index->staticPropertyFetches[$class][$property] = true;
		}

		if ($node instanceof Expr\ClassConstFetch && $node->class instanceof Name && $node->name instanceof Identifier) {
			$class = $this->normalizeName($node->class->toString());
			$constant = $node->name->toLowerString();
			if ($class !== 'self' && $class !== 'static' && $class !== 'parent') {
				$this->index->typeReferences[$class] = true;
				$this->index->classConstFetches[$class][$constant] = true;
			}
		}

		if ($node instanceof Expr\FuncCall && $node->name instanceof Name) {
			$name = $this->normalizeName($node->name->toString());
			$this->index->functionCalls[$name] = true;
			$parts = explode('\\', $name);
			$this->index->functionCalls[end($parts)] = true;
		}

		if ($node instanceof Expr\Instanceof_ && $node->class instanceof Name) {
			$this->index->typeReferences[$this->normalizeName($node->class->toString())] = true;
		}

		if ($node instanceof Node\Stmt\Catch_ && isset($node->types)) {
			foreach ($node->types as $type) {
				$this->recordType($type);
			}
		}

		return null;
	}

	public function leaveNode(Node $node)
	{
		if ($node instanceof ClassLike && $this->className($node) !== null) {
			array_pop($this->classStack);
		}
		return null;
	}

	private function recordClassLike(ClassLike $node): void
	{
		$name = $this->className($node);
		if ($name === null) {
			return;
		}
		$kind = 'class';
		if ($node instanceof Interface_) {
			$kind = 'interface';
		} elseif ($node instanceof Trait_) {
			$kind = 'trait';
		} elseif ($node instanceof Enum_) {
			$kind = 'enum';
		}

		$entry = [
			'kind' => $kind,
			'methods' => [],
			'properties' => [],
			'constants' => [],
			'cases' => [],
			'parent' => null,
			'interfaces' => [],
			'traits' => [],
		];

		if ($node instanceof Class_ && $node->extends !== null) {
			$entry['parent'] = $this->normalizeName($node->extends->toString());
			$this->index->typeReferences[$entry['parent']] = true;
		}
		if ($node instanceof Interface_) {
			foreach ($node->extends as $interface) {
				$interfaceName = $this->normalizeName($interface->toString());
				$entry['interfaces'][] = $interfaceName;
				$this->index->typeReferences[$interfaceName] = true;
			}
		} elseif ($node instanceof Class_ || $node instanceof Enum_) {
			foreach ($node->implements as $interface) {
				$interfaceName = $this->normalizeName($interface->toString());
				$entry['interfaces'][] = $interfaceName;
				$this->index->typeReferences[$interfaceName] = true;
			}
		}

		foreach ($node->getMethods() as $method) {
			$entry['methods'][$method->name->toLowerString()] = true;
		}
		foreach ($node->stmts as $stmt) {
			if ($stmt instanceof Property) {
				foreach ($stmt->props as $property) {
					$entry['properties'][$property->name->toLowerString()] = true;
				}
				$this->recordType($stmt->type);
			} elseif ($stmt instanceof ClassConst) {
				foreach ($stmt->consts as $constant) {
					$entry['constants'][$constant->name->toLowerString()] = true;
				}
				$this->recordType($stmt->type);
			} elseif ($stmt instanceof Node\Stmt\EnumCase) {
				$entry['cases'][$stmt->name->toLowerString()] = true;
			} elseif ($stmt instanceof TraitUse) {
				foreach ($stmt->traits as $trait) {
					$traitName = $this->normalizeName($trait->toString());
					$entry['traits'][] = $traitName;
					$this->index->typeReferences[$traitName] = true;
				}
			}
		}
		$this->index->classLikes[$name] = $entry;
	}

	private function className(ClassLike $node): ?string
	{
		if (isset($node->namespacedName)) {
			return $this->normalizeName($node->namespacedName->toString());
		}
		if ($node->name !== null) {
			return $this->normalizeName($node->name->toString());
		}
		return null;
	}

	private function resolveClassName(string $name): ?string
	{
		$normalized = $this->normalizeName($name);
		if ($normalized === 'self' || $normalized === 'static') {
			return $this->classStack === [] ? null : end($this->classStack);
		}
		if ($normalized === 'parent') {
			if ($this->classStack === []) {
				return null;
			}
			$current = end($this->classStack);
			return $this->index->classLikes[$current]['parent'] ?? null;
		}
		return $normalized;
	}

	private function normalizeName(string $name): string
	{
		return strtolower(ltrim($name, '\\'));
	}

	/**
	 * @param mixed $type
	 */
	private function recordType($type): void
	{
		if ($type === null) {
			return;
		}
		if (is_array($type)) {
			foreach ($type as $inner) {
				$this->recordType($inner);
			}
			return;
		}
		if ($type instanceof Node\NullableType) {
			$this->recordType($type->type);
			return;
		}
		if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
			foreach ($type->types as $inner) {
				$this->recordType($inner);
			}
			return;
		}
		if ($type instanceof Name) {
			$name = $this->normalizeName($type->toString());
			if ( ! in_array($name, ['self', 'static', 'parent'], true)) {
				$this->index->typeReferences[$name] = true;
			}
		}
	}

	private function recordExpression(Expr $expression): void
	{
		if ($expression instanceof Expr\New_ && $expression->class instanceof Name) {
			$class = $this->normalizeName($expression->class->toString());
			$this->index->typeReferences[$class] = true;
			$this->index->instantiations[$class] = true;
		}
	}
}
