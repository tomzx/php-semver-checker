<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Const_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PHPSemVerChecker\Analyzer\TraitAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class TraitAnalyzerTest extends TestCase {
	public function testCompareSimilarTrait()
	{
		$before = new Registry();
		$after = new Registry();

		$traitBefore = new Trait_('tmp');
		$before->addTrait($traitBefore);

		$traitAfter = new Trait_('tmp');
		$after->addTrait($traitAfter);

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertNoDifference($report);
	}

	public function testTraitRemoved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp'));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'trait';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V037', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Trait was removed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testTraitAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$after->addTrait(new Trait_('tmp'));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'trait';
		$expectedLevel = Level::MINOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V046', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Trait was added.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testTraitCaseChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('testTRAIT'));
		$after->addTrait(new Trait_('testtrait'));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'trait';
		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V155', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Trait name case was changed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('testtrait', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testTraitNamespaceDoNotOverlap()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp'));
		$trait = new Trait_('tmp');
		$trait->namespacedName = Name::concat('namespaceTmp', 'tmp');
		$before->addTrait($trait);

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'trait';
		$expectedLevel = Level::MAJOR;
		$this->assertCount(2, $report[$context][$expectedLevel], 'Traits with similar names but different namespace are possibly considered the same in the analyzer logic');
	}

	/**
	 * @dataProvider providerTraitConstantAdded
	 */
	public function testTraitConstantAdded($modifier, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp'));
		$after->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifier),
			],
		]));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'trait', $expectedLevel);
		$this->assertSame($code, $report['trait'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['trait'][$expectedLevel][0]->getTarget());
	}

	public function providerTraitConstantAdded()
	{
		return [
			[Class_::MODIFIER_PUBLIC, 'V244'],
			[Class_::MODIFIER_PROTECTED, 'V245'],
			[Class_::MODIFIER_PRIVATE, 'V246'],
		];
	}

	/**
	 * @dataProvider providerTraitConstantRemoved
	 */
	public function testTraitConstantRemoved($modifier, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifier),
			],
		]));
		$after->addTrait(new Trait_('tmp'));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'trait', $expectedLevel);
		$this->assertSame($code, $report['trait'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['trait'][$expectedLevel][0]->getTarget());
	}

	public function providerTraitConstantRemoved()
	{
		return [
			[Class_::MODIFIER_PUBLIC, 'V247'],
			[Class_::MODIFIER_PROTECTED, 'V248'],
			[Class_::MODIFIER_PRIVATE, 'V249'],
		];
	}

	public function testTraitConstantValueChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				]),
			],
		]));
		$after->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(2)),
				]),
			],
		]));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V250');
		Assert::assertDifference($report, 'trait', $expectedLevel);
		$this->assertSame('V250', $report['trait'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['trait'][$expectedLevel][0]->getTarget());
	}

	/**
	 * @dataProvider providerTraitConstantVisibility
	 */
	public function testTraitConstantVisibility($modifierBefore, $modifierAfter, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifierBefore),
			],
		]));
		$after->addTrait(new Trait_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				], $modifierAfter),
			],
		]));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'trait', $expectedLevel);
		$this->assertSame($code, $report['trait'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['trait'][$expectedLevel][0]->getTarget());
	}

	public function providerTraitConstantVisibility()
	{
		return [
			[Class_::MODIFIER_PUBLIC, Class_::MODIFIER_PROTECTED, 'V251'],
			[Class_::MODIFIER_PROTECTED, Class_::MODIFIER_PUBLIC, 'V252'],
		];
	}

	public function testTraitMethodAddedExistsInUsedTrait()
	{
		$before = new Registry();
		$after = new Registry();

		$baseTrait = new Trait_('base', [
			'stmts' => [new ClassMethod('foo')],
		]);
		$before->addTrait($baseTrait);
		$before->addTrait(new Trait_('child', [
			'stmts' => [new TraitUse([new Name('base')])],
		]));

		$after->addTrait($baseTrait);
		$after->addTrait(new Trait_('child', [
			'stmts' => [
				new TraitUse([new Name('base')]),
				new ClassMethod('foo'),
			],
		]));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'trait', Level::PATCH);
		$this->assertSame('V261', $report['trait'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['trait'][Level::PATCH][0]->getTarget());
	}

	public function testTraitMethodRemovedExistsInUsedTrait()
	{
		$before = new Registry();
		$after = new Registry();

		$baseTrait = new Trait_('base', [
			'stmts' => [new ClassMethod('foo')],
		]);
		$before->addTrait($baseTrait);
		$before->addTrait(new Trait_('child', [
			'stmts' => [
				new TraitUse([new Name('base')]),
				new ClassMethod('foo'),
			],
		]));

		$after->addTrait($baseTrait);
		$after->addTrait(new Trait_('child', [
			'stmts' => [new TraitUse([new Name('base')])],
		]));

		$analyzer = new TraitAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'trait', Level::PATCH);
		$this->assertSame('V264', $report['trait'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['trait'][Level::PATCH][0]->getTarget());
	}
}
