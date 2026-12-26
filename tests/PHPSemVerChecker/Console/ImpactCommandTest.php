<?php

namespace PHPSemVerChecker\Test\Console;

use PHPSemVerChecker\Console\Command\ImpactCommand;
use PHPSemVerChecker\Console\InspectableArgvInput;
use PHPSemVerChecker\Test\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class ImpactCommandTest extends TestCase
{
	public function testReportsImpactedChanges()
	{
		$directory = sys_get_temp_dir().'/php-semver-checker-impact-command-test-'.uniqid();
		mkdir($directory.'/project', 0777, true);
		try {
			file_put_contents($directory.'/project/Child.php', <<<'PHP'
<?php
class Child extends \Acme\Base {
	public function foo() {}
}
PHP
			);
			$results = $directory.'/compare.json';
			file_put_contents($results, json_encode([
				'level' => 'MAJOR',
				'changes' => [
					'class' => [[
						'level' => 'MAJOR',
						'location' => 'source.php',
						'line' => 1,
						'target' => 'Acme\Base::foo',
						'reason' => '[public] Method has been added.',
						'code' => 'V015',
					]],
					'function' => [[
						'level' => 'MAJOR',
						'location' => 'source.php',
						'line' => 1,
						'target' => 'Acme::unused',
						'reason' => 'Function has been removed.',
						'code' => 'V001',
					]],
				],
			]));

			$command = new ImpactCommand();
			$input = new InspectableArgvInput([
				'php-semver-checker',
				$directory.'/project',
				$results,
				'--levels=major',
			]);
			$output = new BufferedOutput();

			$exitCode = $command->run($input, $output);

			$this->assertSame(0, $exitCode);
			$text = $output->fetch();
			$this->assertStringContainsString('Acme\Base::foo', $text);
			$this->assertStringContainsString('V015', $text);
			$this->assertStringNotContainsString('V001', $text);
		} finally {
			@unlink($directory.'/project/Child.php');
			@rmdir($directory.'/project');
			@unlink($results);
			@rmdir($directory);
		}
	}
}
