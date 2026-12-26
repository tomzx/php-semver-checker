<?php

namespace PHPSemVerChecker\Test\Reporter;

use Mockery as m;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\Reporter\MarkdownReporter;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;

class MarkdownReporterTest extends TestCase
{
	public function testOutputRendersMarkdownTables()
	{
		$report = new Report();
		$majorOperation = m::mock('PHPSemVerChecker\Operation\Operation');
		$patchOperation = m::mock('PHPSemVerChecker\Operation\Operation');

		$majorOperation->shouldReceive('getLevel')->andReturn(Level::MAJOR);
		$patchOperation->shouldReceive('getLevel')->andReturn(Level::PATCH);
		$report->addFunction($majorOperation);
		$report->addClass($patchOperation);

		$majorOperation->shouldReceive('getLocation')->andReturn('src/Foo.php')
			->shouldReceive('getLine')->andReturn(4)
			->shouldReceive('getTarget')->andReturn('foo')
			->shouldReceive('getReason')->andReturn('Function has been removed.')
			->shouldReceive('getCode')->andReturn('V001');
		$patchOperation->shouldReceive('getLocation')->andReturn('src/Bar.php')
			->shouldReceive('getLine')->andReturn(8)
			->shouldReceive('getTarget')->andReturn('Bar::baz')
			->shouldReceive('getReason')->andReturn('A | pipe')
			->shouldReceive('getCode')->andReturn('V023');

		$markdown = (new MarkdownReporter($report, '/tmp/report.md'))
			->setLevels([Level::PATCH, Level::MAJOR])
			->getOutput();

		$this->assertStringContainsString('Suggested semantic versioning change: **MAJOR**', $markdown);
		$this->assertStringContainsString('## Function (MAJOR)', $markdown);
		$this->assertStringContainsString('| Level | Location | Target | Reason | Code |', $markdown);
		$this->assertStringContainsString('| --- | --- | --- | --- | --- |', $markdown);
		$this->assertStringContainsString('| MAJOR | src/Foo.php:4 | foo | Function has been removed. | V001 |', $markdown);
		$this->assertStringContainsString('| PATCH | src/Bar.php:8 | Bar::baz | A \\| pipe | V023 |', $markdown);
		$this->assertLessThan(strpos($markdown, '| MAJOR |'), strpos($markdown, '| PATCH |'));
	}
}
