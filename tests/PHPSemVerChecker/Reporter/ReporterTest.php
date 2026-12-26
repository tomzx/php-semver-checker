<?php

namespace PHPSemVerChecker\Test\Reporter;

use Mockery as m;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\Reporter\Reporter;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\NullOutput;

class ReporterTest extends TestCase {
	public function testOutput()
	{
		$output = new NullOutput();
		$report = m::mock('PHPSemVerChecker\Report\Report');
		$operation = m::mock('PHPSemVerChecker\Operation\Operation');

		$levels = [
			Level::PATCH => [],
			Level::MINOR => [],
			Level::MAJOR => [],
		];

		$differences = [
			'class'     => [
				Level::PATCH => [],
				Level::MINOR => [],
				Level::MAJOR => [
					$operation
				],
			],
			'function'  => $levels,
			'interface' => $levels,
			'method'    => $levels,
			'trait'     => $levels,
		];

		$report->shouldReceive('getSuggestedLevel')->andReturn(Level::MAJOR)
			->shouldReceive('hasDifferences')->with('class', m::type('array'))->andReturn(true)
			->shouldReceive('getLevelForContextWithinLevels')->with('class', m::type('array'))->andReturn(Level::MAJOR)
			->shouldReceive('offsetGet')->with('class')->andReturn($differences['class'])
			->shouldReceive('hasDifferences')->andReturn(false);

		$operation->shouldReceive('getLocation')->once()->andReturn('test-location')
			->shouldReceive('getLine')->once()->andReturn(1)
			->shouldReceive('getTarget')->once()->andReturn('test-target')
			->shouldReceive('getReason')->once()->andReturn('test-reason')
			->shouldReceive('getCode')->once()->andReturn('test-code');

		$reporter = new Reporter($report);
		$reporter->output($output);

		$this->assertTrue(true);
	}

	public function testOutputFiltersAndOrdersLevels()
	{
		$report = new Report();
		$majorOperation = m::mock('PHPSemVerChecker\Operation\Operation');
		$minorOperation = m::mock('PHPSemVerChecker\Operation\Operation');
		$patchOperation = m::mock('PHPSemVerChecker\Operation\Operation');

		$majorOperation->shouldReceive('getLevel')->andReturn(Level::MAJOR);
		$minorOperation->shouldReceive('getLevel')->andReturn(Level::MINOR);
		$patchOperation->shouldReceive('getLevel')->andReturn(Level::PATCH);
		$report->addClass($majorOperation);
		$report->addClass($minorOperation);
		$report->addClass($patchOperation);

		foreach ([$minorOperation, $patchOperation] as $operation) {
			$operation->shouldReceive('getLocation')->andReturn('test-location')
				->shouldReceive('getLine')->andReturn(1)
				->shouldReceive('getTarget')->andReturn('test-target')
				->shouldReceive('getReason')->andReturn('test-reason')
				->shouldReceive('getCode')->andReturn('test-code');
		}

		$output = new BufferedOutput();
		$reporter = new Reporter($report);
		$reporter->setLevels([Level::PATCH, Level::MINOR]);
		$reporter->output($output);

		$text = $output->fetch();
		$this->assertStringContainsString('Suggested semantic versioning change: MAJOR', $text);
		$this->assertStringContainsString('Class (MINOR)', $text);
		$this->assertStringContainsString('| PATCH |', $text);
		$this->assertStringContainsString('| MINOR |', $text);
		$this->assertStringNotContainsString('| MAJOR |', $text);
		$this->assertLessThan(strpos($text, '| MINOR |'), strpos($text, '| PATCH |'));
	}
}
