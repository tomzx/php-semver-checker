<?php

namespace PHPSemVerChecker\Test\Console;

use PHPSemVerChecker\Console\Command\ComparePackageCommand;
use PHPSemVerChecker\Console\InspectableArgvInput;
use PHPSemVerChecker\Package\PackageFetcher;
use PHPSemVerChecker\Test\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class ComparePackageCommandTest extends TestCase
{
	public function testDownloadsAndComparesPackageVersions()
	{
		$fetcher = new class extends PackageFetcher {
			public function fetch(string $package, string $version, string $targetDirectory): void
			{
				file_put_contents($targetDirectory.'/composer.json', json_encode([
					'autoload' => ['psr-4' => ['Acme\\' => 'src/']],
					'autoload-dev' => ['psr-4' => ['Tests\\' => 'tests/']],
				]));
				mkdir($targetDirectory.'/src', 0777, true);
				mkdir($targetDirectory.'/tests', 0777, true);
				if ($version === '1.0.0') {
					file_put_contents($targetDirectory.'/src/A.php', "<?php\nclass A { public function foo() {} }\n");
					file_put_contents($targetDirectory.'/tests/RemovedTest.php', "<?php\nclass RemovedTest {}\n");
				} else {
					file_put_contents($targetDirectory.'/src/A.php', "<?php\nclass A { }\n");
				}
			}
		};

		$markdownPath = sys_get_temp_dir().'/php-semver-checker-package-'.uniqid().'.md';
		try {
			$command = new ComparePackageCommand($fetcher);
			$input = new InspectableArgvInput([
				'php-semver-checker',
				'acme/demo',
				'1.0.0',
				'1.1.0',
				'--to-markdown='.$markdownPath,
			]);
			$output = new BufferedOutput();

			$exitCode = $command->run($input, $output);

			$this->assertSame(0, $exitCode);
			$text = $output->fetch();
			$this->assertStringContainsString('Fetching acme/demo 1.0.0 and 1.1.0...', $text);
			$this->assertStringContainsString('Suggested semantic versioning change: MAJOR', $text);
			$this->assertStringContainsString('V006', $text);
			$this->assertStringNotContainsString('V005', $text);
			$this->assertFileExists($markdownPath);
			$this->assertStringContainsString('| MAJOR |', (string) file_get_contents($markdownPath));
		} finally {
			@unlink($markdownPath);
		}
	}
}
