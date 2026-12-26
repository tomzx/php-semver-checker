<?php

namespace PHPSemVerChecker\Test\Reporter;

use Mockery as m;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\Reporter\HtmlReporter;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;

class HtmlReporterTest extends TestCase
{
	public function testOutputCreatesHtmlAndStylesheet()
	{
		$report = new Report();
		$majorOperation = m::mock('PHPSemVerChecker\Operation\Operation');
		$patchOperation = m::mock('PHPSemVerChecker\Operation\Operation');

		$majorOperation->shouldReceive('getLevel')->andReturn(Level::MAJOR);
		$patchOperation->shouldReceive('getLevel')->andReturn(Level::PATCH);
		$report->addClass($majorOperation);
		$report->addClass($patchOperation);

		$patchOperation->shouldReceive('getLocation')->andReturn('/project/src/Foo.php')
			->shouldReceive('getLine')->andReturn(10)
			->shouldReceive('getTarget')->andReturn('Foo::bar')
			->shouldReceive('getReason')->andReturn('<script>alert("x")</script>')
			->shouldReceive('getCode')->andReturn('V001');

		$directory = sys_get_temp_dir().'/php-semver-checker-html-test-'.uniqid();
		try {
			$reporter = new HtmlReporter($report, $directory);
			$reporter->setFullPath(true);
			$reporter->setLevels([Level::PATCH]);
			$reporter->output();

			$this->assertFileExists($directory.'/index.html');
			$this->assertFileExists($directory.'/style.css');

			$html = file_get_contents($directory.'/index.html');
			$this->assertIsString($html);
			$this->assertStringContainsString('Suggested semantic versioning change: <strong>MAJOR</strong>', $html);
			$this->assertStringContainsString('Class (PATCH)', $html);
			$this->assertStringContainsString('Foo::bar', $html);
			$this->assertStringContainsString('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', $html);
			$this->assertStringNotContainsString('<script>', $html);
			$this->assertStringNotContainsString('MAJOR</td>', $html);
		} finally {
			@unlink($directory.'/index.html');
			@unlink($directory.'/style.css');
			@rmdir($directory);
		}
	}
}
