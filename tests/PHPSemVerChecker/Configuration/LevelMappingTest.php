<?php

namespace PHPSemVerChecker\Test\Configuration;

use PHPSemVerChecker\Configuration\LevelMapping;
use PHPSemVerChecker\Operation\Operation;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;

class LevelMappingTest extends TestCase
{
	public function testFileOverridesApplyInOrderAndLastMatchWins()
	{
		LevelMapping::setFileOverrides([
			'#src/#' => ['V006' => Level::MINOR],
			'#Console/Commands/#' => ['V006' => Level::PATCH],
		]);

		$operation = new class('src/Console/Commands/Command.php') extends Operation {
			protected $code = 'V006';
			private $location;

			public function __construct(string $location)
			{
				$this->location = $location;
			}

			public function getLocation(): string
			{
				return $this->location;
			}

			public function getLine(): int
			{
				return 1;
			}
		};

		$this->assertSame(Level::PATCH, $operation->getLevel());
		$this->assertSame(Level::MINOR, LevelMapping::getLevelForCode('V006', 'src/Foo.php'));
		$this->assertSame(Level::MAJOR, LevelMapping::getLevelForCode('V006', 'other/Foo.php'));
	}

	public function testGlobalOverridesResetBetweenCalls()
	{
		LevelMapping::setOverrides(['V006' => Level::MINOR]);
		$this->assertSame(Level::MINOR, LevelMapping::getLevelForCode('V006'));

		LevelMapping::setOverrides([]);
		$this->assertSame(Level::MAJOR, LevelMapping::getLevelForCode('V006'));
	}
}
