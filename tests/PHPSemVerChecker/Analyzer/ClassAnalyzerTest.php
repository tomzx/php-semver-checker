<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Const_;
use PhpParser\Node\Scalar\Int_;
use PHPSemVerChecker\Analyzer\ClassAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class ClassAnalyzerTest extends TestCase {
	public function testSimilarClasses()
	{
		$before = new Registry();
		$after = new Registry();

		$classBefore = new Class_('tmp');
		$before->addClass($classBefore);

		$classAfter = new Class_('tmp');
		$after->addClass($classAfter);

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertNoDifference($report);
	}

	public function testClassAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$after->addClass(new Class_('tmp'));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MINOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V014', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Class was added.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testClassRemoved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp'));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V005', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Class was removed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testClassCaseChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('TestCLASS'));
		$after->addClass(new Class_('TestClass'));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V154', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Class name case was changed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('TestClass', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testNewConstructorAddedNotMatchingSupertypeConstructor()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
		]));
		$before->addClass(new Class_('parent'));

		$after->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
			'stmts'   => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]));
		$after->addClass(new Class_('parent'));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V012', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[public] New constructor (does not match supertype).', $report[$context][$expectedLevel][0]->getReason());
	}

	public function testNewConstructorAddedMatchingSupertypeConstructor()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
		]));
		$before->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
			'stmts'   => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));
		$after->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V015', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Method has been added.', $report[$context][$expectedLevel][0]->getReason());
	}

	public function testNewConstructorAddedMatchingSupertypeConstructorInGrandparent()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
		]));
		$before->addClass(new Class_('parent', [
			'extends' => new Name('grandparent'),
		]));
		$before->addClass(new Class_('grandparent', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PROTECTED,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'extends' => new Name('parent'),
			'stmts'   => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PROTECTED,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));
		$after->addClass(new Class_('parent', [
			'extends' => new Name('grandparent'),
		]));
		$after->addClass(new Class_('grandparent', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PROTECTED,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V016', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[protected] Method has been added.', $report[$context][$expectedLevel][0]->getReason());
	}

	public function testFinalClassProtectedMethodRemoved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type' => Class_::MODIFIER_PROTECTED,
				]),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V022', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[protected] Method has been removed.', $report[$context][$expectedLevel][0]->getReason());
	}

	/**
	 * @dataProvider providerClassModifier
	 */
	public function testClassModifier($attribute, $operation, $code)
	{
		$flag = [
			'final'    => Class_::MODIFIER_FINAL,
			'abstract' => Class_::MODIFIER_ABSTRACT,
			'readonly' => Class_::MODIFIER_READONLY,
		][$attribute];

		$classNone = new Class_('tmp');
		$classFlagged = new Class_('tmp', [
			'flags' => $flag,
		]);

		$before = new Registry();
		$after = new Registry();
		$before->addClass($operation === 'added' ? $classNone : $classFlagged);
		$after->addClass($operation === 'added' ? $classFlagged : $classNone);

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('Class %s modifier %s.', $attribute, $operation), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerClassModifier()
	{
		return [
			['final', 'added', 'V195'],
			['final', 'removed', 'V196'],
			['abstract', 'added', 'V197'],
			['abstract', 'removed', 'V198'],
			['readonly', 'added', 'V199'],
			['readonly', 'removed', 'V200'],
		];
	}

	public function testClassParentChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'extends' => new Name('parentA'),
		]));

		$after->addClass(new Class_('tmp', [
			'extends' => new Name('parentB'),
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V213', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Class parent changed.', $report[$context][$expectedLevel][0]->getReason());
	}

	/**
	 * @dataProvider providerClassInterfaces
	 */
	public function testClassInterfaces($operation, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'implements' => [new Name('interfaceA')],
		]));

		$after->addClass(new Class_('tmp', [
			'implements' => $operation === 'added'
				? [new Name('interfaceA'), new Name('interfaceB')]
				: [],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('Class interface %s.', $operation), $report['class'][$expectedLevel][0]->getReason());
	}

	public function providerClassInterfaces()
	{
		return [
			['added', 'V215'],
			['removed', 'V214'],
		];
	}

	public function testClassConstantRules()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				]),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(2)),
				]),
				new ClassConst([
					new Const_(new Identifier('NEW_ONE'), new Int_(3)),
				], Class_::MODIFIER_PRIVATE),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$this->assertSame('V207', $report['class'][Level::MAJOR][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['class'][Level::MAJOR][0]->getTarget());
		$this->assertSame('V203', $report['class'][Level::PATCH][0]->getCode());
		$this->assertSame('tmp::NEW_ONE', $report['class'][Level::PATCH][0]->getTarget());
	}

	/**
	 * @dataProvider providerClassConstantVisibility
	 */
	public function testClassConstantVisibility($modifierBefore, $modifierAfter, $code, $level)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifierBefore),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifierAfter),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', $level);
		$this->assertSame($code, $report['class'][$level][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['class'][$level][0]->getTarget());
	}

	public function providerClassConstantVisibility()
	{
		return [
			[Class_::MODIFIER_PUBLIC, Class_::MODIFIER_PROTECTED, 'V208', Level::MAJOR],
			[Class_::MODIFIER_PROTECTED, Class_::MODIFIER_PRIVATE, 'V208', Level::MAJOR],
			[Class_::MODIFIER_PROTECTED, Class_::MODIFIER_PUBLIC, 'V209', Level::MINOR],
			[Class_::MODIFIER_PRIVATE, Class_::MODIFIER_PROTECTED, 'V209', Level::MINOR],
		];
	}

	public function testClassConstantValueChangedOnNonPublicConstant()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], Class_::MODIFIER_PRIVATE),
			],
		]));

		$after->addClass(new Class_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(2)),
				], Class_::MODIFIER_PRIVATE),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', Level::MAJOR);
		$this->assertSame('V207', $report['class'][Level::MAJOR][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['class'][Level::MAJOR][0]->getTarget());
	}

	public function testClassMethodAddedExistsInSupertype()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$before->addClass(new Class_('child', [
			'extends' => new Name('parent'),
		]));

		$after->addClass(new Class_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$after->addClass(new Class_('child', [
			'extends' => new Name('parent'),
			'stmts' => [new ClassMethod('foo')],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', Level::PATCH);
		$this->assertSame('V253', $report['class'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['class'][Level::PATCH][0]->getTarget());
	}

	public function testClassMethodRemovedExistsInSupertype()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$before->addClass(new Class_('child', [
			'extends' => new Name('parent'),
			'stmts' => [new ClassMethod('foo')],
		]));

		$after->addClass(new Class_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$after->addClass(new Class_('child', [
			'extends' => new Name('parent'),
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', Level::PATCH);
		$this->assertSame('V256', $report['class'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['class'][Level::PATCH][0]->getTarget());
	}

	public function testClassParentRemovedWithAllMethodsPreserved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));
		$before->addClass(new Class_('child', [
			'extends' => new Name('parent'),
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));

		$after->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));
		$after->addClass(new Class_('child', [
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', Level::PATCH);
		$this->assertSame('V267', $report['class'][Level::PATCH][0]->getCode());
		$this->assertSame('child', $report['class'][Level::PATCH][0]->getTarget());
	}

	public function testClassParentRemovedWithMethodLost()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));
		$before->addClass(new Class_('child', [
			'extends' => new Name('parent'),
			'stmts' => [new ClassMethod('foo')],
		]));

		$after->addClass(new Class_('parent', [
			'stmts' => [
				new ClassMethod('foo'),
				new ClassMethod('bar'),
			],
		]));
		$after->addClass(new Class_('child', [
			'stmts' => [new ClassMethod('foo')],
		]));

		$analyzer = new ClassAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'class', Level::MAJOR);
		$this->assertSame('V213', $report['class'][Level::MAJOR][0]->getCode());
	}
}
