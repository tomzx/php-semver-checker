<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Filter;

class SourceFilter
{
	/**
	 * Count files with identical content without removing them from the
	 * arrays. Unchanged files must still be scanned so supertypes and
	 * other declarations remain available during analysis.
	 *
	 * @param array $filesBefore
	 * @param array $filesAfter
	 * @return int
	 */
	public function countIdentical(array $filesBefore, array $filesAfter): int
	{
		$hashedBefore = [];
		foreach ($filesBefore as $fileBefore) {
			$hashedBefore[sha1(file_get_contents($fileBefore))] = $fileBefore;
		}

		$hashedAfter = [];
		foreach ($filesAfter as $fileAfter) {
			$hashedAfter[sha1(file_get_contents($fileAfter))] = $fileAfter;
		}

		return count(array_intersect_key($hashedBefore, $hashedAfter));
	}

	/**
	 * @param array $filesBefore
	 * @param array $filesAfter
	 * @return int
	 */
	public function filter(array &$filesBefore, array &$filesAfter): int
	{
		$hashedBefore = [];
		foreach ($filesBefore as $fileBefore) {
			$hashedBefore[sha1(file_get_contents($fileBefore))] = $fileBefore;
		}

		$hashedAfter = [];
		foreach ($filesAfter as $fileAfter) {
			$hashedAfter[sha1(file_get_contents($fileAfter))] = $fileAfter;
		}

		$intersection = array_intersect_key($hashedBefore, $hashedAfter);
		$filesBefore = array_values(array_diff_key($hashedBefore, $intersection));
		$filesAfter = array_values(array_diff_key($hashedAfter, $intersection));
		return count($intersection);
	}
}
