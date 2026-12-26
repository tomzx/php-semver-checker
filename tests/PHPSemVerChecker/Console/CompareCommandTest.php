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
		$toMarkdown = $this->directory.'/report.md';
		$command = new CompareCommand();
		$input = new InspectableArgvInput([
			'php-semver-checker',
			$this->directory.'/before',
			$this->directory.'/after',
			'--levels=patch',
			'--to-file='.$toFile,
			'--to-html='.$toHtml,
			'--to-markdown='.$toMarkdown,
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

		$this->assertFileExists($toMarkdown);
		$markdownContents = file_get_contents($toMarkdown);
		$this->assertStringContainsString('Suggested semantic versioning change: **PATCH**', $markdownContents);
		$this->assertStringContainsString('| PATCH |', $markdownContents);
		$this->assertStringContainsString('V023', $markdownContents);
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

	public function testFileLevelMappingChangesOperationLevel()
	{
		mkdir($this->directory.'/before/src/Console/Commands', 0777, true);
		mkdir($this->directory.'/after/src/Console/Commands', 0777, true);
		file_put_contents($this->directory.'/before/src/Console/Commands/Command.php', <<<'PHP'
<?php
class Command {
	public function foo() {}
}
PHP
		);
		file_put_contents($this->directory.'/after/src/Console/Commands/Command.php', <<<'PHP'
<?php
class Command {
}
PHP
		);
		$configPath = $this->directory.'/config.json';
		file_put_contents($configPath, json_encode([
			'level' => [
				'file-mapping' => [
					'#Console/Commands/#' => ['V006' => 'MINOR'],
				],
			],
		]));

		$command = new CompareCommand();
		$input = new InspectableArgvInput([
			'php-semver-checker',
			$this->directory.'/before',
			$this->directory.'/after',
			'--config='.$configPath,
		]);
		$output = new BufferedOutput();

		$exitCode = $command->run($input, $output);

		$this->assertSame(0, $exitCode);
		$text = $output->fetch();
		$this->assertStringContainsString('Suggested semantic versioning change: MINOR', $text);
		$this->assertStringContainsString('V006', $text);
		$this->assertStringContainsString('| MINOR |', $text);
	}

	public function testComposerOptionInfersIncludeAndExcludePaths()
	{
		$composer = json_encode([
			'autoload' => ['psr-4' => ['App\\' => 'src/']],
			'autoload-dev' => ['psr-4' => ['Tests\\' => 'tests/']],
		]);
		foreach (['before', 'after'] as $side) {
			mkdir($this->directory.'/'.$side.'/src', 0777, true);
			mkdir($this->directory.'/'.$side.'/tests', 0777, true);
			file_put_contents($this->directory.'/'.$side.'/composer.json', $composer);
		}
		file_put_contents($this->directory.'/before/src/Foo.php', <<<'PHP'
<?php
class Foo {
	public function foo() { return 1; }
}
PHP
		);
		file_put_contents($this->directory.'/after/src/Foo.php', <<<'PHP'
<?php
class Foo {
	public function foo() { return 2; }
}
PHP
		);
		file_put_contents($this->directory.'/before/tests/RemovedTest.php', <<<'PHP'
<?php
class RemovedTest {}
PHP
		);

		$command = new CompareCommand();
		$input = new InspectableArgvInput([
			'php-semver-checker',
			$this->directory.'/before',
			$this->directory.'/after',
			'--composer',
		]);
		$output = new BufferedOutput();

		$exitCode = $command->run($input, $output);

		$this->assertSame(0, $exitCode);
		$text = $output->fetch();
		$this->assertStringContainsString('Suggested semantic versioning change: PATCH', $text);
		$this->assertStringContainsString('V023', $text);
		$this->assertStringNotContainsString('V005', $text);
	}
}
