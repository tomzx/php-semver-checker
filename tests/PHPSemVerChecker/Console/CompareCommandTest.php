<?php

namespace PHPSemVerChecker\Test\Console;

use PHPSemVerChecker\Console\Command\CompareCommand;
use PHPSemVerChecker\Console\InspectableArgvInput;
use PHPSemVerChecker\Test\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class CompareCommandTest extends TestCase
{
	private $directory;

	protected function setUp(): void
	{
		parent::setUp();
		$this->directory = sys_get_temp_dir().'/php-semver-checker-command-test-'.uniqid();
		mkdir($this->directory.'/before', 0777, true);
		mkdir($this->directory.'/after', 0777, true);
	}

	protected function tearDown(): void
	{
		$this->removeDirectory($this->directory);
		parent::tearDown();
	}

	private function removeDirectory(string $directory): void
	{
		if ( ! is_dir($directory)) {
			return;
		}
		foreach (scandir($directory) as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $directory.'/'.$entry;
			if (is_dir($path)) {
				$this->removeDirectory($path);
			} else {
				unlink($path);
			}
		}
		rmdir($directory);
	}

	public function testOutputsFilteredReportToConsoleFileAndHtml()
	{
		file_put_contents($this->directory.'/before/Test.php', <<<'PHP'
<?php
class Test {
	public function foo() {}
}
PHP
);
		file_put_contents($this->directory.'/before/Invalid.php', '<?php class {');
		file_put_contents($this->directory.'/after/Test.php', <<<'PHP'
<?php
class Test {
	public function foo() { return 1; }
}
PHP
);

		$toFile = $this->directory.'/report.txt';
		$toHtml = $this->directory.'/report';
		$command = new CompareCommand();
		$input = new InspectableArgvInput([
			'php-semver-checker',
			$this->directory.'/before',
			$this->directory.'/after',
			'--levels=patch',
			'--to-file='.$toFile,
			'--to-html='.$toHtml,
		]);
		$output = new BufferedOutput();

		$exitCode = $command->run($input, $output);

		$this->assertSame(0, $exitCode);
		$text = $output->fetch();
		$this->assertStringContainsString('Some files could not be parsed and were skipped:', $text);
		$this->assertStringContainsString('Invalid.php', $text);
		$this->assertStringContainsString('Suggested semantic versioning change: PATCH', $text);

		$this->assertFileExists($toFile);
		$fileContents = file_get_contents($toFile);
		$this->assertStringContainsString('Suggested semantic versioning change: PATCH', $fileContents);
		$this->assertStringContainsString('V023', $fileContents);

		$this->assertFileExists($toHtml.'/index.html');
		$this->assertFileExists($toHtml.'/style.css');
		$htmlContents = file_get_contents($toHtml.'/index.html');
		$this->assertStringContainsString('V023', $htmlContents);
		$this->assertStringContainsString('Suggested semantic versioning change: <strong>PATCH</strong>', $htmlContents);
	}

	public function testResolvesSupertypesFromUnchangedFiles()
	{
		$parentCode = <<<'PHP'
<?php
class ParentClass {
	public function foo() {}
}
PHP;
		file_put_contents($this->directory.'/before/ParentClass.php', $parentCode);
		file_put_contents($this->directory.'/after/ParentClass.php', $parentCode);
		file_put_contents($this->directory.'/before/ChildClass.php', <<<'PHP'
<?php
class ChildClass extends ParentClass {}
PHP
		);
		file_put_contents($this->directory.'/after/ChildClass.php', <<<'PHP'
<?php
class ChildClass extends ParentClass {
	public function foo() {}
}
PHP
		);

		$command = new CompareCommand();
		$input = new InspectableArgvInput([
			'php-semver-checker',
			$this->directory.'/before',
			$this->directory.'/after',
		]);
		$output = new BufferedOutput();

		$exitCode = $command->run($input, $output);

		$this->assertSame(0, $exitCode);
		$text = $output->fetch();
		$this->assertStringContainsString('Suggested semantic versioning change: PATCH', $text);
		$this->assertStringContainsString('V253', $text);
		$this->assertStringContainsString('ChildClass::foo', $text);
	}
}
