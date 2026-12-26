<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\PropertyProperty;
use PHPSemVerChecker\Analyzer\PropertyAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Operation\Visibility;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class ClassPropertyAnalyzerTest extends TestCase {
	public function testCompareSimilarProperty()
	{
		$classBefore = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		Assert::assertNoDifference($report);
	}

	public function testPublicPropertyRemoved()
	{
		$classBefore = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$classAfter = new Class_('tmp');

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V008', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Property has been removed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testPropertyAdded()
	{
		$classBefore = new Class_('tmp');

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$context = 'class';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V019', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Property has been added.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report[$context][$expectedLevel][0]->getTarget());
	}

	/**
	 * @dataProvider providerPropertyType
	 */
	public function testPropertyType($context, $operation, $code)
	{
		$contextConstructor = $context === 'trait' ? \PhpParser\Node\Stmt\Trait_::class : Class_::class;

		$propertyNone = fn ($flags) => new Property($flags, [
			new PropertyProperty('tmpProperty'),
		]);

		$propertyString = fn ($flags) => new Property($flags, [
			new PropertyProperty('tmpProperty'),
		], type: new Name('string'));

		$propertyInt = fn ($flags) => new Property($flags, [
			new PropertyProperty('tmpProperty'),
		], type: new Name('int'));

		[$before, $after] = [
			'added'   => [$propertyNone, $propertyString],
			'removed' => [$propertyString, $propertyNone],
			'changed' => [$propertyString, $propertyInt],
		][$operation];

		$contextBefore = new $contextConstructor('tmp', [
			'stmts' => [$before(Class_::MODIFIER_PUBLIC)],
		]);

		$contextAfter = new $contextConstructor('tmp', [
			'stmts' => [$after(Class_::MODIFIER_PUBLIC)],
		]);

		$analyzer = new PropertyAnalyzer($context);
		$report = $analyzer->analyze($contextBefore, $contextAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[public] Property type %s.', $operation), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerPropertyType()
	{
		return [
			['class', 'added', 'V181'],
			['class', 'removed', 'V182'],
			['class', 'changed', 'V183'],
			['trait', 'added', 'V184'],
			['trait', 'removed', 'V185'],
			['trait', 'changed', 'V186'],
		];
	}

	public function testPropertyDefaultValueChanged()
	{
		$classBefore = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty', new Int_(1)),
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty', new Int_(2)),
				]),
			],
		]);

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$context = 'class';
		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V187', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Property default value changed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report[$context][$expectedLevel][0]->getTarget());
	}

	/**
	 * @dataProvider providerPropertyModifier
	 */
	public function testPropertyModifier($attribute, $operation, $code)
	{
		$flag = [
			'static'   => Class_::MODIFIER_STATIC,
			'readonly' => Class_::MODIFIER_READONLY,
		][$attribute];

		$classNone = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$classFlagged = new Class_('tmp', [
			'stmts' => [
				new Property(Class_::MODIFIER_PUBLIC | $flag, [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		[$before, $after] = $operation === 'added' ? [$classNone, $classFlagged] : [$classFlagged, $classNone];

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[public] Property %s modifier %s.', $attribute, $operation), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerPropertyModifier()
	{
		return [
			['static', 'added', 'V189'],
			['static', 'removed', 'V190'],
			['readonly', 'added', 'V193'],
			['readonly', 'removed', 'V242'],
		];
	}

	/**
	 * @dataProvider providerPropertyVisibility
	 */
	public function testPropertyVisibility($operation, $code, $visibilityBefore, $visibilityAfter)
	{
		$classBefore = new Class_('tmp', [
			'stmts' => [
				new Property(Visibility::getModifier($visibilityBefore), [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new Property(Visibility::getModifier($visibilityAfter), [
					new PropertyProperty('tmpProperty'),
				]),
			],
		]);

		$analyzer = new PropertyAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Property visibility %s.', $visibilityAfter, $operation), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::$tmpProperty', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerPropertyVisibility()
	{
		return [
			['narrowed', 'V163', 'public', 'protected'],
			['narrowed', 'V163', 'protected', 'private'],
			['widened', 'V164', 'private', 'public'],
		];
	}
}
