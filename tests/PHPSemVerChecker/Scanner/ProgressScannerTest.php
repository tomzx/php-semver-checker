<?php

namespace PHPSemVerChecker\Test\Scanner;

use PHPSemVerChecker\Scanner\ProgressScanner;
use PHPSemVerChecker\Scanner\Scanner;
use PHPSemVerChecker\Test\TestCase;
use Symfony\Component\Console\Output\NullOutput;

class ProgressScannerTest extends TestCase
{
	public function testRunJobsRecordsParseErrorsAndContinues()
	{
		$invalidFile = realpath(__DIR__.'/../../fixtures/general/InvalidCode.php');
		$validFile = realpath(__DIR__.'/../../fixtures/before/ClassRemoved.php');
		$scanner = new Scanner();
		$progress = new ProgressScanner(new NullOutput());
		$progress->addJob('test', [$invalidFile, $validFile], $scanner);

		$progress->runJobs();

		$skipped = $progress->getSkippedFiles();
		$this->assertArrayHasKey($invalidFile, $skipped);
		$this->assertStringContainsString('Parse Error', $skipped[$invalidFile]);
		$this->assertArrayNotHasKey($validFile, $skipped);
		$this->assertNotEmpty($scanner->getRegistry()->data['class']);
	}
}
