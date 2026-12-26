<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Const_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use PHPSemVerChecker\Analyzer\EnumAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class EnumAnalyzerTest extends TestCase
{
	public function testSimilarEnums()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('string'),
			'stmts'      => [
				new EnumCase(new Identifier('A'), new String_('va')),
			],
		]));

		$after->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('string'),
			'stmts'      => [
				new EnumCase(new Identifier('A'), new String_('va')),
			],
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertNoDifference($report);
	}

	public function testEnumAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$after->addEnum(new Enum_('tmp'));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'enum';
		$expectedLevel = LevelMapping::getLevelForCode('V234');
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V234', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Enum was added.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testEnumRemoved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp'));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'enum';
		$expectedLevel = LevelMapping::getLevelForCode('V235');
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V235', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Enum was removed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	/**
	 * @dataProvider providerEnumCases
	 */
	public function testEnumCases($operation, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('string'),
			'stmts'      => [
				new EnumCase(new Identifier('A'), new String_('va')),
			],
		]));

		$afterStmts = $operation === 'added'
			? [
				new EnumCase(new Identifier('A'), new String_('va')),
				new EnumCase(new Identifier('B'), new String_('vb')),
			]
			: ($operation === 'removed'
				? []
				: [
					new EnumCase(new Identifier('A'), new String_('new-value')),
				]);

		$after->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('string'),
			'stmts'      => $afterStmts,
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		$expectedTarget = $operation === 'added' ? 'tmp::B' : 'tmp::A';
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame($code, $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('Enum case %s.', $operation), $report['enum'][$expectedLevel][0]->getReason());
		$this->assertSame($expectedTarget, $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function providerEnumCases()
	{
		return [
			['added', 'V236'],
			['removed', 'V237'],
			['value changed', 'V238'],
		];
	}

	public function testEnumBackingTypeChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('string'),
		]));

		$after->addEnum(new Enum_('tmp', [
			'scalarType' => new Identifier('int'),
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'enum';
		$expectedLevel = LevelMapping::getLevelForCode('V239');
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V239', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Enum backing type changed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	/**
	 * @dataProvider providerEnumInterfaces
	 */
	public function testEnumInterfaces($operation, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp', [
			'implements' => [new Name('interfaceA')],
		]));

		$after->addEnum(new Enum_('tmp', [
			'implements' => $operation === 'added'
				? [new Name('interfaceA'), new Name('interfaceB')]
				: [],
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame($code, $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('Enum interface %s.', $operation), $report['enum'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function providerEnumInterfaces()
	{
		return [
			['added', 'V240'],
			['removed', 'V241'],
		];
	}

	public function testEnumMethodAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp'));
		$after->addEnum(new Enum_('tmp', [
			'stmts' => [
				new ClassMethod('foo', [
					'type' => Class_::MODIFIER_PUBLIC,
				]),
			],
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V017');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V017', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::foo', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function testEnumMethodReturnTypeChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp', [
			'stmts' => [
				new ClassMethod('foo', [
					'type'       => Class_::MODIFIER_PUBLIC,
					'returnType' => new Name('int'),
				]),
			],
		]));
		$after->addEnum(new Enum_('tmp', [
			'stmts' => [
				new ClassMethod('foo', [
					'type'       => Class_::MODIFIER_PUBLIC,
					'returnType' => new Name('string'),
				]),
			],
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V141');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V141', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::foo', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function testEnumMethodVisibilityNarrowed()
	{
		$before = new Registry();
		$after = new Registry();

		$method = fn ($modifier) => new ClassMethod('foo', ['type' => $modifier]);

		$before->addEnum(new Enum_('tmp', ['stmts' => [$method(Class_::MODIFIER_PUBLIC)]]));
		$after->addEnum(new Enum_('tmp', ['stmts' => [$method(Class_::MODIFIER_PRIVATE)]]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V148');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V148', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::foo', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function testEnumConstantAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addEnum(new Enum_('tmp'));
		$after->addEnum(new Enum_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				]),
			],
		]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V201');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V201', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function testEnumConstantValueChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$const = fn ($value) => new ClassConst([
			new Const_(new Identifier('VERSION'), new Int_($value)),
		]);

		$before->addEnum(new Enum_('tmp', ['stmts' => [$const(1)]]));
		$after->addEnum(new Enum_('tmp', ['stmts' => [$const(2)]]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V207');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V207', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['enum'][$expectedLevel][0]->getTarget());
	}

	public function testEnumConstantVisibilityNarrowed()
	{
		$before = new Registry();
		$after = new Registry();

		$const = fn ($modifier) => new ClassConst([
			new Const_(new Identifier('VERSION'), new Int_(1)),
		], $modifier);

		$before->addEnum(new Enum_('tmp', ['stmts' => [$const(Class_::MODIFIER_PUBLIC)]]));
		$after->addEnum(new Enum_('tmp', ['stmts' => [$const(Class_::MODIFIER_PRIVATE)]]));

		$analyzer = new EnumAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode('V208');
		Assert::assertDifference($report, 'enum', $expectedLevel);
		$this->assertSame('V208', $report['enum'][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report['enum'][$expectedLevel][0]->getTarget());
	}
}
