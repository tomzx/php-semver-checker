<?php

namespace PHPSemVerChecker\Test\Package;

use InvalidArgumentException;
use PHPSemVerChecker\Package\PackageFetcher;
use PHPSemVerChecker\Test\TestCase;
use RuntimeException;

class PackageFetcherTest extends TestCase
{
	private function fetcherWithMetadata(array $metadata): PackageFetcher
	{
		return new class($metadata) extends PackageFetcher {
			private $metadata;

			public function __construct(array $metadata)
			{
				$this->metadata = $metadata;
			}

			protected function loadPackageMetadata(string $package): array
			{
				return $this->metadata;
			}

			public function findUrl(string $package, string $version): string
			{
				return $this->findDistUrl($package, $version);
			}
		};
	}

	public function testFindDistUrlMatchesVersionWithOptionalVPrefix()
	{
		$fetcher = $this->fetcherWithMetadata([
			['version' => 'v1.2.3', 'dist' => ['url' => 'https://example.test/old.zip']],
			['version' => '2.0.0', 'dist' => ['url' => 'https://example.test/new.zip']],
		]);

		$this->assertSame('https://example.test/old.zip', $fetcher->findUrl('acme/demo', '1.2.3'));
		$this->assertSame('https://example.test/old.zip', $fetcher->findUrl('acme/demo', 'v1.2.3'));
		$this->assertSame('https://example.test/new.zip', $fetcher->findUrl('acme/demo', '2.0.0'));
	}

	public function testFindDistUrlThrowsForUnknownVersion()
	{
		$fetcher = $this->fetcherWithMetadata([
			['version' => '1.0.0', 'dist' => ['url' => 'https://example.test/1.0.0.zip']],
		]);

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Could not find version 9.9.9 for package acme/demo on Packagist.');

		$fetcher->findUrl('acme/demo', '9.9.9');
	}

	public function testFetchRejectsInvalidPackageName()
	{
		$fetcher = new PackageFetcher();

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Invalid package name:');

		$fetcher->fetch('not-a-package', '1.0.0', sys_get_temp_dir().'/unused');
	}
}
