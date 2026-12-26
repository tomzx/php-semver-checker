<?php

// PHP 8.6 Features

// Partial function application
$length = strlen(?);
$items = ['a', 'b'];
$mapped = array_map(strtoupper(?), $items);
$startsWithA = str_starts_with(?, 'a');

// Readonly property defaults
interface Rule
{
	public string $parser { get; }
}

final readonly class SlugRule implements Rule
{
	public string $parser = 'SlugParser';
}

// DocComments for function parameters
class DB
{
	/**
	 * Returns up to $limit items matching the $query.
	 */
	public function search(
		/** Terms to search */
		string $query,
		/** Maximum number of results */
		int $limit = 10,
	): array {
		return [];
	}
}

// New functions and classes
function featureFunctions(): void
{
	$clamped = clamp(15, 0, 10);
	$duration = new \Time\Duration(seconds: 1);
	$supported = \SortDirection::Ascending;
}
