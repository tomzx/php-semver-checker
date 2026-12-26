<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Const_;
use PhpParser\Node\Stmt\Interface_;
use PHPSemVerChecker\Analyzer\InterfaceAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class InterfaceAnalyzerTest extends TestCase {
	public function testCompareSimilarInterface()
	{
		$before = new Registry();
		$after = new Registry();

		$interfaceBefore = new Interface_('tmp');
		$before->addInterface($interfaceBefore);

		$interfaceAfter = new Interface_('tmp');
		$after->addInterface($interfaceAfter);

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertNoDifference($report);
	}

	public function testInterfaceRemoved()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('tmp'));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'interface';
		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V033', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Interface was removed.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testInterfaceAdded()
	{
		$before = new Registry();
		$after = new Registry();

		$after->addInterface(new Interface_('tmp'));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'interface';
		$expectedLevel = Level::MINOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V032', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Interface was added.', $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testInterfaceCaseChanged()
	{
		$before = new Registry();
		$after = new Registry();

		$interfaceBefore = new Interface_('TestInterface');
		$before->addInterface($interfaceBefore);

		$interfaceAfter = new Interface_('testinterface');
		$after->addInterface($interfaceAfter);

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'interface';
		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V153', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('Interface name case was changed.', $report[$context][$expectedLevel][0]->getReason());
	}

	public function testInterfaceNamespaceDoNotOverlap()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('tmp'));
		$interface = new Interface_('tmp');
		$interface->namespacedName = Name::concat('namespaceTmp', 'tmp');
		$before->addInterface($interface);

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'interface';
		$expectedLevel = Level::MAJOR;
		$this->assertCount(2, $report[$context][$expectedLevel], 'Interfaces with similar names but different namespace are possibly considered the same in the analyzer logic');
	}

	/**
	 * @dataProvider providerInterfaceParents
	 */
	public function testInterfaceParents($operation, $code)
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('tmp', [
			'extends' => [new Name('parentA')],
		]));

		$after->addInterface(new Interface_('tmp', [
			'extends' => $operation === 'added'
				? [new Name('parentA'), new Name('parentB')]
				: [],
		]));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'interface', $expectedLevel);
		$this->assertSame($code, $report['interface'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('Interface parent %s.', $operation), $report['interface'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp', $report['interface'][$expectedLevel][0]->getTarget());
	}

	public function providerInterfaceParents()
	{
		return [
			['added', 'V216'],
			['removed', 'V217'],
		];
	}

	public function testInterfaceConstantRules()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('tmp'));

		$after->addInterface(new Interface_('tmp', [
			'stmts' => [
				new ClassConst([
					new Const_(new Identifier('VERSION'), new Int_(1)),
				]),
			],
		]));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		$context = 'interface';
		$expectedLevel = Level::MINOR;
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame('V210', $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame('tmp::VERSION', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function testInterfaceMethodAddedExistsInSupertype()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$before->addInterface(new Interface_('child', [
			'extends' => [new Name('parent')],
		]));

		$after->addInterface(new Interface_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$after->addInterface(new Interface_('child', [
			'extends' => [new Name('parent')],
			'stmts' => [new ClassMethod('foo')],
		]));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'interface', Level::PATCH);
		$this->assertSame('V259', $report['interface'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['interface'][Level::PATCH][0]->getTarget());
	}

	public function testInterfaceMethodRemovedExistsInSupertype()
	{
		$before = new Registry();
		$after = new Registry();

		$before->addInterface(new Interface_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$before->addInterface(new Interface_('child', [
			'extends' => [new Name('parent')],
			'stmts' => [new ClassMethod('foo')],
		]));

		$after->addInterface(new Interface_('parent', [
			'stmts' => [new ClassMethod('foo')],
		]));
		$after->addInterface(new Interface_('child', [
			'extends' => [new Name('parent')],
		]));

		$analyzer = new InterfaceAnalyzer();
		$report = $analyzer->analyze($before, $after);

		Assert::assertDifference($report, 'interface', Level::PATCH);
		$this->assertSame('V260', $report['interface'][Level::PATCH][0]->getCode());
		$this->assertSame('child::foo', $report['interface'][Level::PATCH][0]->getTarget());
	}
}
