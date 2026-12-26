<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use PHPSemVerChecker\Analyzer\ClassMethodAnalyzer;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Operation\Visibility;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\Assertion\Assert;
use PHPSemVerChecker\Test\TestCase;

class ClassMethodAnalyzerTest extends TestCase
{
	protected function getConstructorForContext($context)
	{
		return [
			'class'     => Class_::class,
			'interface' => Interface_::class,
			'trait'     => Trait_::class,
		][$context];
	}

	/**
	 * @dataProvider providerSimilar
	 */
	public function testCompareSimilarClassMethod($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		Assert::assertNoDifference($report);
	}

	public function providerSimilar()
	{
		return [
			['class', 'public', null],
			['class', 'protected', null],
			['class', 'private', null],
			['interface', 'public', null],
			['trait', 'public', null],
			['trait', 'protected', null],
			['trait', 'private', null],
		];
	}

	/**
	 * @dataProvider providerAdded
	 */
	public function testClassMethodAdded($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp');

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method has been added.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerAdded()
	{
		return [
			['class', 'public', 'V015'],
			['class', 'protected', 'V016'],
			['class', 'private', 'V028'],
			['interface', 'public', 'V034'],
			['trait', 'public', 'V047'],
			['trait', 'protected', 'V048'],
			['trait', 'private', 'V057'],
		];
	}

	/**
	 * @dataProvider providerRemoved
	 */
	public function testClassMethodRemoved($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$classAfter = new $constructor('tmp');

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method has been removed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerRemoved()
	{
		return [
			['class', 'public', 'V006'],
			['class', 'protected', 'V007'],
			['class', 'private', 'V029'],
			['interface', 'public', 'V035'],
			['trait', 'public', 'V038'],
			['trait', 'protected', 'V039'],
			['trait', 'private', 'V058'],
		];
	}

	/**
	 * @dataProvider providerSignature
	 */
	public function testSimilarClassMethodSignature($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		Assert::assertNoDifference($report, $context);
	}

	public function providerSignature()
	{
		return [
			['class', 'public', null],
			['class', 'protected', null],
			['class', 'private', null],
			['interface', 'public', null],
			['trait', 'public', null],
			['trait', 'protected', null],
			['trait', 'private', null],
		];
	}

	/**
	 * @dataProvider providerParameterNameChanged
	 */
	public function testCompareSimilarClassMethodWithDifferentParameterName($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('b'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter name changed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterNameChanged()
	{
		return [
			['class', 'public', 'V060'],
			['class', 'protected', 'V061'],
			['class', 'private', 'V062'],
			['interface', 'public', 'V063'],
			['trait', 'public', 'V064'],
			['trait', 'protected', 'V065'],
			['trait', 'private', 'V066'],
		];
	}

	/**
	 * @dataProvider providerParameterAdded
	 */
	public function testCompareSimilarClassMethodWithParameterAdded($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter added.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterAdded()
	{
		return [
			['class', 'public', 'V010'],
			['class', 'protected', 'V011'],
			['class', 'private', 'V031'],
			['interface', 'public', 'V036'],
			['trait', 'public', 'V042'],
			['trait', 'protected', 'V043'],
			['trait', 'private', 'V059'],
		];
	}

	/**
	 * @dataProvider providerParameterRemoved
	 */
	public function testCompareSimilarClassMethodWithParameterRemoved($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter removed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterRemoved()
	{
		return [
			['class', 'public', 'V082'],
			['class', 'protected', 'V083'],
			['class', 'private', 'V084'],
			['interface', 'public', 'V074'],
			['trait', 'public', 'V100'],
			['trait', 'protected', 'V101'],
			['trait', 'private', 'V102'],
		];
	}

	/**
	 * @dataProvider providerParameterTypehintAdded
	 */
	public function testCompareSimilarClassMethodWithParameterTypehintAdded($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter typing added.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterTypehintAdded()
	{
		return [
			['class', 'public', 'V085'],
			['class', 'protected', 'V086'],
			['class', 'private', 'V087'],
			['interface', 'public', 'V075'],
			['trait', 'public', 'V103'],
			['trait', 'protected', 'V104'],
			['trait', 'private', 'V105'],
		];
	}

	/**
	 * @dataProvider providerParameterTypehintRemoved
	 */
	public function testCompareSimilarClassMethodWithParameterTypehintRemoved($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter typing removed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterTypehintRemoved()
	{
		return [
			['class', 'public', 'V088'],
			['class', 'protected', 'V089'],
			['class', 'private', 'V090'],
			['interface', 'public', 'V076'],
			['trait', 'public', 'V106'],
			['trait', 'protected', 'V107'],
			['trait', 'private', 'V108'],
		];
	}

	/**
	 * @dataProvider providerParameterDefaultAdded
	 */
	public function testCompareSimilarClassMethodWithDefaultParameterAdded($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default added.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterDefaultAdded()
	{
		return [
			['class', 'public', 'V091'],
			['class', 'protected', 'V092'],
			['class', 'private', 'V093'],
			['interface', 'public', 'V077'],
			['trait', 'public', 'V109'],
			['trait', 'protected', 'V110'],
			['trait', 'private', 'V111'],
		];
	}

	/**
	 * @dataProvider providerParameterDefaultRemoved
	 */
	public function testCompareSimilarClassMethodWithDefaultParameterRemoved($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default removed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterDefaultRemoved()
	{
		return [
			['class', 'public', 'V094'],
			['class', 'protected', 'V095'],
			['class', 'private', 'V096'],
			['interface', 'public', 'V078'],
			['trait', 'public', 'V112'],
			['trait', 'protected', 'V113'],
			['trait', 'private', 'V114'],
		];
	}

	/**
	 * @dataProvider providerParameterDefaultValueChanged
	 */
	public function testCompareSimilarClassMethodWithDefaultParameterValueChanged($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someNewDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default value changed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerParameterDefaultValueChanged()
	{
		return [
			['class', 'public', 'V097'],
			['class', 'protected', 'V098'],
			['class', 'private', 'V099'],
			['interface', 'public', 'V079'],
			['trait', 'public', 'V115'],
			['trait', 'protected', 'V116'],
			['trait', 'private', 'V117'],
		];
	}

	/**
	 * @dataProvider providerImplementation
	 */
	public function testSimilarClassMethodImplementation($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someMethod'),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someMethod'),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		Assert::assertNoDifference($report);
	}

	public function providerImplementation()
	{
		return [
			['class', 'public', null],
			['class', 'protected', null],
			['class', 'private', null],
			['interface', 'public', null],
			['trait', 'public', null],
			['trait', 'protected', null],
			['trait', 'private', null],
		];
	}

	/**
	 * @dataProvider providerImplementationChanged
	 */
	public function testClassMethodImplementationChanged($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someMethod'),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someOtherMethod'),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method implementation changed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerImplementationChanged()
	{
		return [
			['class', 'public', 'V023'],
			['class', 'protected', 'V024'],
			['class', 'private', 'V025'],
			['trait', 'public', 'V052'],
			['trait', 'protected', 'V053'],
			['trait', 'private', 'V054'],
		];
	}

	/**
	 * @dataProvider providerCaseChanged
	 */
	public function testClassMethodCaseChanged($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$classBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someMethod'),
					],
				]),
			],
		]);

		$classAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpmethod', [
					'type'   => Visibility::getModifier($visibility),
					'stmts' => [
						new MethodCall(new Variable('test'), 'someMethod'),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($classBefore, $classAfter);

		Assert::assertDifference($report, $context, Level::PATCH);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method name case was changed.', $visibility), $report[$context][$expectedLevel][0]->getReason());
	}

	public function providerCaseChanged()
	{
		return [
			['class', 'public', 'V150'],
			['class', 'protected', 'V156'],
			['class', 'private', 'V157'],
			['trait', 'public', 'V152'],
			['trait', 'protected', 'V158'],
			['trait', 'private', 'V159'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodAdded
	 */
	public function testFinalClassMethodAdded($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method has been added.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodAdded()
	{
		return [
			['public', 'V017'],
			['protected', 'V018'],
			['private', 'V030'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodRemoved
	 */
	public function testFinalClassMethodRemoved($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method has been removed.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodRemoved()
	{
		return [
			['public', 'V006'],
			['protected', 'V022'],
			['private', 'V029'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterAdded
	 */
	public function testFinalClassMethodParameterAdded($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter added.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterAdded()
	{
		return [
			['public', 'V080'],
			['protected', 'V021'],
			['private', 'V081'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterRemoved
	 */
	public function testFinalClassMethodParameterRemoved($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter removed.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterRemoved()
	{
		return [
			['public', 'V118'],
			['protected', 'V119'],
			['private', 'V120'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterTypingAdded
	 */
	public function testFinalClassMethodParameterTypingAdded($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter typing added.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterTypingAdded()
	{
		return [
			['public', 'V121'],
			['protected', 'V122'],
			['private', 'V123'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterTypingRemoved
	 */
	public function testFinalClassMethodParameterTypingRemoved($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter typing removed.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterTypingRemoved()
	{
		return [
			['public', 'V124'],
			['protected', 'V125'],
			['private', 'V126'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterDefaultAdded
	 */
	public function testFinalClassMethodParameterDefaultAdded($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default added.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterDefaultAdded()
	{
		return [
			['public', 'V127'],
			['protected', 'V128'],
			['private', 'V129'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterDefaultRemoved
	 */
	public function testFinalClassMethodParameterDefaultRemoved($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default removed.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterDefaultRemoved()
	{
		return [
			['public', 'V130'],
			['protected', 'V131'],
			['private', 'V132'],
		];
	}

	/**
	 * @dataProvider providerFinalClassMethodParameterDefaultValueChanged
	 */
	public function testFinalClassMethodParameterDefaultValueChanged($visibility, $code)
	{
		$classBefore = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$classAfter = new Class_('tmp', [
			'flags' => Class_::MODIFIER_FINAL,
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), new String_('someNewDefaultValue'), new Name('B')),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame($code, $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter default value changed.', $visibility), $report['class'][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report['class'][$expectedLevel][0]->getTarget());
	}

	public function providerFinalClassMethodParameterDefaultValueChanged()
	{
		return [
			['public', 'V133'],
			['protected', 'V134'],
			['private', 'V135'],
		];
	}

	/**
	 * @dataProvider providerMethodReturnType
	 */
	public function testMethodReturnType($context, $operation, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$visibility = 'public';

		$contextNone = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type' => Visibility::getModifier($visibility),
				]),
			],
		]);

		$contextString = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'       => Visibility::getModifier($visibility),
					'returnType' => new Name('string'),
				]),
			],
		]);

		$contextInt = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'       => Visibility::getModifier($visibility),
					'returnType' => new Name('int'),
				]),
			],
		]);

		[$before, $after] = [
			'added'   => [$contextNone, $contextString],
			'removed' => [$contextString, $contextNone],
			'changed' => [$contextString, $contextInt],
		][$operation];

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method return type %s.', $visibility, $operation), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerMethodReturnType()
	{
		return [
			['class', 'added', 'V139'],
			['class', 'removed', 'V140'],
			['class', 'changed', 'V141'],
			['interface', 'added', 'V142'],
			['interface', 'removed', 'V143'],
			['interface', 'changed', 'V144'],
			['trait', 'added', 'V145'],
			['trait', 'removed', 'V146'],
			['trait', 'changed', 'V147'],
		];
	}

	/**
	 * @dataProvider providerMethodVisibility
	 */
	public function testMethodVisibility($context, $operation, $code, $visibilityBefore, $visibilityAfter)
	{
		$constructor = $this->getConstructorForContext($context);
		$contextBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type' => Visibility::getModifier($visibilityBefore),
				]),
			],
		]);

		$contextAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type' => Visibility::getModifier($visibilityAfter),
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($contextBefore, $contextAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method visibility %s.', $visibilityAfter, $operation), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerMethodVisibility()
	{
		return [
			['class', 'narrowed', 'V148', 'public', 'protected'],
			['class', 'narrowed', 'V148', 'protected', 'private'],
			['class', 'widened', 'V149', 'private', 'public'],
			['trait', 'narrowed', 'V161', 'public', 'protected'],
			['trait', 'widened', 'V162', 'private', 'protected'],
		];
	}

	/**
	 * @dataProvider providerMethodModifier
	 */
	public function testMethodModifier($context, $attribute, $operation, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$visibility = 'public';
		$flag = [
			'static'   => Class_::MODIFIER_STATIC,
			'final'    => Class_::MODIFIER_FINAL,
			'abstract' => Class_::MODIFIER_ABSTRACT,
		][$attribute];

		$contextBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type' => Visibility::getModifier($visibility),
				]),
			],
		]);

		$contextAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'  => Visibility::getModifier($visibility) | $flag,
				]),
			],
		]);

		[$before, $after] = $operation === 'added' ? [$contextBefore, $contextAfter] : [$contextAfter, $contextBefore];

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method %s modifier %s.', $visibility, $attribute, $operation), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerMethodModifier()
	{
		return [
			['class', 'static', 'added', 'V167'],
			['class', 'static', 'removed', 'V168'],
			['class', 'final', 'added', 'V173'],
			['class', 'final', 'removed', 'V174'],
			['class', 'abstract', 'added', 'V177'],
			['class', 'abstract', 'removed', 'V178'],
			['interface', 'static', 'added', 'V171'],
			['interface', 'static', 'removed', 'V172'],
			['trait', 'static', 'added', 'V169'],
			['trait', 'final', 'added', 'V175'],
			['trait', 'final', 'removed', 'V176'],
			['trait', 'abstract', 'added', 'V179'],
			['trait', 'abstract', 'removed', 'V180'],
		];
	}

	/**
	 * @dataProvider providerMethodParameterFlag
	 */
	public function testMethodParameterFlag($context, $attribute, $operation, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$visibility = 'public';
		$position = [
			'by-ref'   => 3,
			'variadic' => 4,
		][$attribute];

		$buildParams = function (bool $flag) use ($position) {
			$args = [new Variable('a'), null, null, false, false];
			$args[$position] = $flag;
			return [new Param(...$args)];
		};

		$contextBefore = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => $buildParams(false),
				]),
			],
		]);

		$contextAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('tmpMethod', [
					'type'   => Visibility::getModifier($visibility),
					'params' => $buildParams(true),
				]),
			],
		]);

		[$before, $after] = $operation === 'added' ? [$contextBefore, $contextAfter] : [$contextAfter, $contextBefore];

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($before, $after);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] Method parameter %s %s.', $visibility, $attribute, $operation), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::tmpMethod', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerMethodParameterFlag()
	{
		return [
			['class', 'by-ref', 'added', 'V220'],
			['class', 'by-ref', 'removed', 'V221'],
			['interface', 'by-ref', 'added', 'V222'],
			['trait', 'by-ref', 'added', 'V224'],
			['trait', 'by-ref', 'removed', 'V225'],
			['class', 'variadic', 'added', 'V228'],
			['class', 'variadic', 'removed', 'V229'],
			['interface', 'variadic', 'added', 'V230'],
			['trait', 'variadic', 'added', 'V232'],
			['trait', 'variadic', 'removed', 'V233'],
		];
	}

	/**
	 * @dataProvider providerNewConstructorAdded
	 */
	public function testNewConstructorAddedNotMatchingSupertype($context, $visibility, $code)
	{
		$constructor = $this->getConstructorForContext($context);
		$contextBefore = new $constructor('tmp');

		$contextAfter = new $constructor('tmp', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Visibility::getModifier($visibility),
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer($context);
		$report = $analyzer->analyze($contextBefore, $contextAfter);

		$expectedLevel = LevelMapping::getLevelForCode($code);
		Assert::assertDifference($report, $context, $expectedLevel);
		$this->assertSame($code, $report[$context][$expectedLevel][0]->getCode());
		$this->assertSame(sprintf('[%s] New constructor (does not match supertype).', $visibility), $report[$context][$expectedLevel][0]->getReason());
		$this->assertSame('tmp::__construct', $report[$context][$expectedLevel][0]->getTarget());
	}

	public function providerNewConstructorAdded()
	{
		return [
			['class', 'public', 'V012'],
			['class', 'protected', 'V013'],
			['trait', 'public', 'V044'],
			['trait', 'protected', 'V045'],
		];
	}

	public function testNewPrivateConstructorAdded()
	{
		$classBefore = new Class_('tmp');

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PRIVATE,
					'params' => [
						new Param(new Variable('a'), null),
					],
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = Level::PATCH;
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame('V028', $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame('[private] Method has been added.', $report['class'][$expectedLevel][0]->getReason());
	}

	public function testNewConstructorWithoutParametersAdded()
	{
		$classBefore = new Class_('tmp');

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
				]),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class');
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame('V015', $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Method has been added.', $report['class'][$expectedLevel][0]->getReason());
	}

	public function testNewConstructorMatchingSupertypeConstructor()
	{
		$classBefore = new Class_('tmp');

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
					],
				]),
			],
		]);

		$supertypeConstructor = new ClassMethod('__construct', [
			'params' => [
				new Param(new Variable('a'), null, new Name('A')),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class', null, null, $supertypeConstructor);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame('V015', $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame('[public] Method has been added.', $report['class'][$expectedLevel][0]->getReason());
	}

	public function testNewConstructorNotMatchingSupertypeConstructor()
	{
		$classBefore = new Class_('tmp');

		$classAfter = new Class_('tmp', [
			'stmts' => [
				new ClassMethod('__construct', [
					'type'   => Class_::MODIFIER_PUBLIC,
					'params' => [
						new Param(new Variable('a'), null, new Name('A')),
						new Param(new Variable('b'), null, new Name('B')),
					],
				]),
			],
		]);

		$supertypeConstructor = new ClassMethod('__construct', [
			'params' => [
				new Param(new Variable('a'), null, new Name('A')),
			],
		]);

		$analyzer = new ClassMethodAnalyzer('class', null, null, $supertypeConstructor);
		$report = $analyzer->analyze($classBefore, $classAfter);

		$expectedLevel = Level::MAJOR;
		Assert::assertDifference($report, 'class', $expectedLevel);
		$this->assertSame('V012', $report['class'][$expectedLevel][0]->getCode());
		$this->assertSame('[public] New constructor (does not match supertype).', $report['class'][$expectedLevel][0]->getReason());
	}
}
