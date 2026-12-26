<?php

namespace PHPSemVerChecker\Test\Analyzer;

use PHPSemVerChecker\Analyzer\Analyzer;
use PHPSemVerChecker\Report\Report;
use PHPSemVerChecker\Scanner\Scanner;
use PHPSemVerChecker\SemanticVersioning\Level;
use PHPSemVerChecker\Test\TestCase;

class InternalApiTest extends TestCase
{
	private function analyze(string $before, string $after): Report
	{
		$identifier = bin2hex(random_bytes(6));
		$beforeFile = sys_get_temp_dir().'/php-semver-checker-internal-before-'.$identifier.'.php';
		$afterFile = sys_get_temp_dir().'/php-semver-checker-internal-after-'.$identifier.'.php';
		file_put_contents($beforeFile, $before);
		file_put_contents($afterFile, $after);

		try {
			$scannerBefore = new Scanner();
			$scannerBefore->scan($beforeFile);
			$scannerAfter = new Scanner();
			$scannerAfter->scan($afterFile);

			return (new Analyzer())->analyze($scannerBefore->getRegistry(), $scannerAfter->getRegistry());
		} finally {
			@unlink($beforeFile);
			@unlink($afterFile);
		}
	}

	public function testInternalDeclarationsAndMembersAreIgnored()
	{
		$before = <<<'PHP'
<?php
/** @internal */
class InternalClass {
	public function before(): int { return 1; }
}

/** @internal */
interface InternalInterface {
	public function before(): void;
}

/** @internal */
trait InternalTrait {
	public function before(): int { return 1; }
}

/** @internal */
enum InternalEnum: string {
	case Before = 'before';
}

/** @internal */
function internal_function(): int { return 1; }

class PublicClass {
	/** @internal */
	public int $internalProperty = 1;
	/** @internal */
	public const INTERNAL_CONSTANT = 'before';
	/** @internal */
	public function internalMethod(int $value): int { return $value; }
	public function kept(): int { return 1; }
}

interface PublicInterface {
	/** @internal */
	public function internalMethod(): int;
	public function keptMethod(): int;
}

trait PublicTrait {
	/** @internal */
	public int $internalProperty = 1;
	/** @internal */
	public function internalMethod(): int { return 1; }
}

enum PublicEnum: string {
	/** @internal */
	case InternalCase = 'before';
	case KeptCase = 'before';
}
PHP;
		$after = <<<'PHP'
<?php
/** @internal */
class InternalClass {
	public function after(string $value): string { return $value; }
}

/** @internal */
class AddedInternalClass {
}

/** @internal */
interface InternalInterface {
	public function after(): int;
}

/** @internal */
trait InternalTrait {
	public function after(): string { return 'after'; }
}

/** @internal */
enum InternalEnum: string {
	case After = 'after';
}

/** @internal */
function internal_function(): string { return 'after'; }

class PublicClass {
	/** @internal */
	public string $addedInternalProperty = 'after';
	/** @internal */
	public const INTERNAL_CONSTANT = 'after';
	/** @internal */
	public function addedInternalMethod(): void {}
	public function kept(): int { return 2; }
}

interface PublicInterface {
	public function keptMethod(): int;
}

trait PublicTrait {
}

enum PublicEnum: string {
	case KeptCase = 'before';
}
PHP;

		$report = $this->analyze($before, $after);

		$this->assertSame(Level::PATCH, $report->getSuggestedLevel());
		$this->assertFalse($report->hasDifferences('function'));
		$this->assertFalse($report->hasDifferences('interface'));
		$this->assertFalse($report->hasDifferences('trait'));
		$this->assertFalse($report->hasDifferences('enum'));
		$this->assertCount(0, $report['class'][Level::MAJOR]);
		$this->assertCount(0, $report['class'][Level::MINOR]);
		$this->assertCount(1, $report['class'][Level::PATCH]);
		$this->assertSame('V023', $report['class'][Level::PATCH][0]->getCode());
		$this->assertSame('PublicClass::kept', $report['class'][Level::PATCH][0]->getTarget());
	}

	public function testBecomingInternalIsReportedAsRemoved()
	{
		$before = <<<'PHP'
<?php
function becomingInternal() {}

class ClassBecomingInternal {
}

class PublicClass {
	public function methodBecomingInternal() {}
}
PHP;
		$after = <<<'PHP'
<?php
/** @internal */
function becomingInternal() {}

/** @internal */
class ClassBecomingInternal {
}

class PublicClass {
	/** @internal */
	public function methodBecomingInternal() {}
}
PHP;

		$report = $this->analyze($before, $after);

		$this->assertSame(Level::MAJOR, $report->getSuggestedLevel());
		$this->assertTrue($report->hasDifferences('function', Level::MAJOR));
		$classMajor = $report['class'][Level::MAJOR];
		$codes = array_map(static fn ($operation): string => $operation->getCode(), $classMajor);
		sort($codes);
		$this->assertSame(['V005', 'V006'], $codes);
	}

	public function testInternalBecomingPublicIsReportedAsAdded()
	{
		$before = <<<'PHP'
<?php
/** @internal */
function becomingPublic() {}

/** @internal */
class ClassBecomingPublic {
}

class PublicClass {
	/** @internal */
	public function methodBecomingPublic() {}
}
PHP;
		$after = <<<'PHP'
<?php
function becomingPublic() {}

class ClassBecomingPublic {
}

class PublicClass {
	public function methodBecomingPublic() {}
}
PHP;

		$report = $this->analyze($before, $after);

		$this->assertSame(Level::MAJOR, $report->getSuggestedLevel());
		$this->assertTrue($report->hasDifferences('function', Level::MINOR));
		$this->assertTrue($report->hasDifferences('class', Level::MINOR));
		$this->assertTrue($report->hasDifferences('class', Level::MAJOR));
		$classMajor = $report['class'][Level::MAJOR];
		$this->assertCount(1, $classMajor);
		$this->assertSame('V015', $classMajor[0]->getCode());
		$this->assertSame('PublicClass::methodBecomingPublic', $classMajor[0]->getTarget());
	}

	public function testInternalSupertypeMethodDoesNotCountAsExistingMethod()
	{
		$before = <<<'PHP'
<?php
class ParentClass {
	/** @internal */
	public function foo() {}
}

class ChildClass extends ParentClass {
}
PHP;
		$after = <<<'PHP'
<?php
class ParentClass {
	/** @internal */
	public function foo() {}
}

class ChildClass extends ParentClass {
	public function foo() {}
}
PHP;

		$report = $this->analyze($before, $after);

		$this->assertSame(Level::MAJOR, $report->getSuggestedLevel());
		$this->assertCount(1, $report['class'][Level::MAJOR]);
		$this->assertSame('V015', $report['class'][Level::MAJOR][0]->getCode());
		$this->assertSame('ChildClass::foo', $report['class'][Level::MAJOR][0]->getTarget());
	}
}
