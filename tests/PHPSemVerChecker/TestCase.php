<?php

namespace PHPSemVerChecker\Test;

use Mockery as m;
use PHPSemVerChecker\Configuration\LevelMapping;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class TestCase extends PHPUnitTestCase
{
	protected function tearDown(): void
	{
		m::close();
		LevelMapping::setOverrides([]);
		LevelMapping::setFileOverrides([]);

		parent::tearDown();
	}
}
