<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPSemVerChecker\Analyzer\ClassAnalyzer;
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

		$before->addClass(new Class_('tmp'));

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

		$before->addClass(new Class_('tmp'));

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

		$before->addClass(new Class_('tmp'));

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
}
