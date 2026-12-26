<?php

namespace PHPSemVerChecker\Test\Impact;

use PHPSemVerChecker\Impact\ImpactAnalyzer;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;

class ImpactAnalyzerTest extends TestCase
{
	private $directory;

	protected function setUp(): void
	{
		parent::setUp();
		$this->directory = sys_get_temp_dir().'/php-semver-checker-impact-test-'.uniqid();
		mkdir($this->directory.'/project', 0777, true);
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
		foreach (scandir($directory) ?: [] as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $directory.'/'.$entry;
			if (is_dir($path) && ! is_link($path)) {
				$this->removeDirectory($path);
			} else {
				unlink($path);
			}
		}
		rmdir($directory);
	}

	private function writeProjectFile(string $relativePath, string $contents): void
	{
		$path = $this->directory.'/project/'.$relativePath;
		if ( ! is_dir(dirname($path))) {
			mkdir(dirname($path), 0777, true);
		}
		file_put_contents($path, $contents);
	}

	private function analyze(array $changes, string $context): \PHPSemVerChecker\Report\Report
	{
		$path = $this->directory.'/compare.json';
		file_put_contents($path, json_encode([
			'level' => 'MAJOR',
			'changes' => [$context => [$changes]],
		]));
		$analyzer = new ImpactAnalyzer();
		return $analyzer->analyze($this->directory.'/project', $path);
	}

	private function change(string $target, string $reason, string $code): array
	{
		return [
			'level'   => 'MAJOR',
			'location' => 'source.php',
			'line'    => 1,
			'target'  => $target,
			'reason'  => $reason,
			'code'    => $code,
		];
	}

	public function testMethodAddedConflictsWithExistingSubclassMethod()
	{
		$this->writeProjectFile('Child.php', <<<'PHP'
<?php
class Child extends \Acme\Base {
	public function foo() {}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Base::foo', '[public] Method has been added.', 'V015'), 'class');

		$this->assertCount(1, $report['class'][Level::MAJOR]);
		$this->assertSame('Acme\Base::foo', $report['class'][Level::MAJOR][0]->getTarget());
	}

	public function testMethodAddedWithoutSubclassConflictIsIgnored()
	{
		$this->writeProjectFile('Other.php', <<<'PHP'
<?php
class Other {
	public function foo() {}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Base::foo', '[public] Method has been added.', 'V015'), 'class');

		$this->assertFalse($report->hasDifferences());
	}

	public function testMethodRemovedCalledByProject()
	{
		$this->writeProjectFile('Consumer.php', <<<'PHP'
<?php
class Consumer {
	public function run(\Acme\Base $base) {
		$base->bar();
	}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Base::bar', '[public] Method has been removed.', 'V006'), 'class');

		$this->assertCount(1, $report['class'][Level::MAJOR]);
	}

	public function testMethodImplementationChangeIsIgnored()
	{
		$this->writeProjectFile('Consumer.php', <<<'PHP'
<?php
class Consumer {
	public function run(\Acme\Base $base) {
		$base->bar();
	}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Base::bar', '[public] Method implementation changed.', 'V023'), 'class');

		$this->assertFalse($report->hasDifferences());
	}

	public function testConstantRemovedAndReferenced()
	{
		$this->writeProjectFile('Consumer.php', <<<'PHP'
<?php
class Consumer {
	public function version() {
		return \Acme\Base::VERSION;
	}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Base::VERSION', '[public] Constant removed.', 'V204'), 'class');

		$this->assertCount(1, $report['class'][Level::MAJOR]);
	}

	public function testInterfaceMethodAddedRequiresImplementation()
	{
		$this->writeProjectFile('Impl.php', <<<'PHP'
<?php
class Impl implements \Acme\Contract {
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Contract::run', '[public] Method has been added.', 'V034'), 'interface');

		$this->assertCount(1, $report['interface'][Level::MAJOR]);
	}

	public function testInterfaceMethodAddedWithExistingImplementationIsIgnored()
	{
		$this->writeProjectFile('Impl.php', <<<'PHP'
<?php
class Impl implements \Acme\Contract {
	public function run() {}
}
PHP
		);

		$report = $this->analyze($this->change('Acme\Contract::run', '[public] Method has been added.', 'V034'), 'interface');

		$this->assertFalse($report->hasDifferences());
	}

	public function testAddedClassConflictsWithProjectClass()
	{
		$this->writeProjectFile('Existing.php', <<<'PHP'
<?php
namespace Acme;
class Existing {}
PHP
		);

		$report = $this->analyze($this->change('Acme\Existing', 'Class was added.', 'V014'), 'class');

		$this->assertCount(1, $report['class'][Level::MAJOR]);
	}

	public function testRemovedFunctionCalledByProject()
	{
		$this->writeProjectFile('Consumer.php', <<<'PHP'
<?php
class Consumer {
	public function run() {
		return \Acme\helper();
	}
}
PHP
		);

		$report = $this->analyze($this->change('Acme::helper', 'Function has been removed.', 'V001'), 'function');

		$this->assertCount(1, $report['function'][Level::MAJOR]);
	}
}
