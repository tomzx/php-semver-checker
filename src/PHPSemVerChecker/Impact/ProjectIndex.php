<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Impact;

use FilesystemIterator;
use PhpParser\Error;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ProjectIndex
{
	/**
	 * @var array<string, array>
	 */
	public $classLikes = [];
	/**
	 * @var array<string, bool>
	 */
	public $functions = [];
	/**
	 * @var array<string, bool>
	 */
	public $typeReferences = [];
	/**
	 * @var array<string, bool>
	 */
	public $instantiations = [];
	/**
	 * @var array<string, bool>
	 */
	public $functionCalls = [];
	/**
	 * @var array<string, bool>
	 */
	public $methodCalls = [];
	/**
	 * @var array<string, array<string, bool>>
	 */
	public $thisMethodCalls = [];
	/**
	 * @var array<string, array<string, bool>>
	 */
	public $staticCalls = [];
	/**
	 * @var array<string, bool>
	 */
	public $propertyFetches = [];
	/**
	 * @var array<string, array<string, bool>>
	 */
	public $thisPropertyAccesses = [];
	/**
	 * @var array<string, array<string, bool>>
	 */
	public $staticPropertyFetches = [];
	/**
	 * @var array<string, array<string, bool>>
	 */
	public $classConstFetches = [];

	/**
	 * @param string $directory
	 * @return self
	 */
	public static function fromDirectory(string $directory): self
	{
		if ( ! is_dir($directory)) {
			throw new \RuntimeException(sprintf('Project directory not found: %s', $directory));
		}

		$index = new self();
		$parser = (new ParserFactory())->createForNewestSupportedVersion();
		$nameResolverTraverser = new NodeTraverser();
		$nameResolverTraverser->addVisitor(new NameResolver());
		$visitorTraverser = new NodeTraverser();
		$visitorTraverser->addVisitor(new ProjectVisitor($index));

		$directoryIterator = new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS);
		$filterIterator = new RecursiveCallbackFilterIterator($directoryIterator, static function (\SplFileInfo $current): bool {
			if ($current->isDir()) {
				return ! in_array($current->getFilename(), ['vendor', 'node_modules', '.git'], true);
			}
			return $current->isFile() && $current->getExtension() === 'php';
		});
		$iterator = new RecursiveIteratorIterator($filterIterator);
		foreach ($iterator as $file) {
			$contents = file_get_contents($file->getPathname());
			if ($contents === false) {
				continue;
			}
			try {
				$statements = $parser->parse($contents);
				if ($statements === null) {
					continue;
				}
				$statements = $nameResolverTraverser->traverse($statements);
				$visitorTraverser->traverse($statements);
			} catch (Error $exception) {
				// Ignore unparsable files in the project being checked.
				continue;
			}
		}

		return $index;
	}
}
