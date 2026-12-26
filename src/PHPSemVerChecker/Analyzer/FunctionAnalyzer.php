<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Analyzer;

use PhpParser\Node\Stmt\Function_;
use PHPSemVerChecker\Comparator\Implementation;
use PHPSemVerChecker\Comparator\Signature;
use PHPSemVerChecker\Comparator\Type;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Operation\FunctionAdded;
use PHPSemVerChecker\Operation\FunctionCaseChanged;
use PHPSemVerChecker\Operation\FunctionImplementationChanged;
use PHPSemVerChecker\Operation\FunctionOperationUnary;
use PHPSemVerChecker\Operation\FunctionParameterAdded;
use PHPSemVerChecker\Operation\FunctionParameterByRefAdded;
use PHPSemVerChecker\Operation\FunctionParameterByRefRemoved;
use PHPSemVerChecker\Operation\FunctionParameterDefaultAdded;
use PHPSemVerChecker\Operation\FunctionParameterDefaultRemoved;
use PHPSemVerChecker\Operation\FunctionParameterDefaultValueChanged;
use PHPSemVerChecker\Operation\FunctionParameterNameChanged;
use PHPSemVerChecker\Operation\FunctionParameterRemoved;
use PHPSemVerChecker\Operation\FunctionParameterTypingAdded;
use PHPSemVerChecker\Operation\FunctionParameterTypingRemoved;
use PHPSemVerChecker\Operation\FunctionParameterVariadicAdded;
use PHPSemVerChecker\Operation\FunctionParameterVariadicRemoved;
use PHPSemVerChecker\Operation\FunctionRemoved;
use PHPSemVerChecker\Operation\FunctionReturnTypeAdded;
use PHPSemVerChecker\Operation\FunctionReturnTypeChanged;
use PHPSemVerChecker\Operation\FunctionReturnTypeRemoved;
use PHPSemVerChecker\Registry\Registry;
use PHPSemVerChecker\Report\Report;

class FunctionAnalyzer
{
	/**
	 * @var string
	 */
	protected $context = 'function';

	/**
	 * @param \PHPSemVerChecker\Registry\Registry $registryBefore
	 * @param \PHPSemVerChecker\Registry\Registry $registryAfter
	 * @return \PHPSemVerChecker\Report\Report
	 */
	public function analyze(Registry $registryBefore, Registry $registryAfter): Report
	{
		$report = new Report();

		$functionsBefore = InternalFilter::filter($registryBefore->data['function']);
		$functionsAfter = InternalFilter::filter($registryAfter->data['function']);

		$filesBeforeKeyed = [];
		$functionsBeforeKeyed = [];
		foreach ($functionsBefore as $key => $functionBefore) {
			$filesBeforeKeyed[strtolower($key)] = $registryBefore->mapping['function'][$key];
			$functionsBeforeKeyed[strtolower($key)] = $functionBefore;
		}

		$filesAfterKeyed = [];
		$functionsAfterKeyed = [];
		foreach ($functionsAfter as $key => $functionAfter) {
			$filesAfterKeyed[strtolower($key)] = $registryAfter->mapping['function'][$key];
			$functionsAfterKeyed[strtolower($key)] = $functionAfter;
		}

		$functionNamesBefore = array_keys($functionsBeforeKeyed);
		$functionNamesAfter = array_keys($functionsAfterKeyed);
		$added = array_diff($functionNamesAfter, $functionNamesBefore);
		$removed = array_diff($functionNamesBefore, $functionNamesAfter);
		$toVerify = array_intersect($functionNamesBefore, $functionNamesAfter);

		foreach ($removed as $key) {
			$fileBefore = $filesBeforeKeyed[$key];
			$functionBefore = $functionsBeforeKeyed[$key];

			$data = new FunctionRemoved($fileBefore, $functionBefore);
			$report->addFunction($data);
		}

		foreach ($toVerify as $key) {
			$fileBefore = $filesBeforeKeyed[$key];
			$functionBefore = $functionsBeforeKeyed[$key];
			$fileAfter = $filesAfterKeyed[$key];
			$functionAfter = $functionsAfterKeyed[$key];

			// Leave non-strict comparison here
			if ($functionBefore != $functionAfter) {
				// Check if the name of the function has changed case.
				// If we entered this section then the normalized names (lowercase) were equal.
				if ($functionBefore->name->toString() !== $functionAfter->name->toString()) {
					$report->addFunction(
						new FunctionCaseChanged(
							$fileBefore,
							$functionBefore,
							$fileAfter,
							$functionAfter
						)
					);
				}

				$this->compareFunctionReturnType($report, $fileBefore, $functionBefore, $fileAfter, $functionAfter);

				$signatureResult = Signature::analyze($functionBefore->getParams(), $functionAfter->getParams());

				$changes = [
					'parameter_added'                 => FunctionParameterAdded::class,
					'parameter_removed'               => FunctionParameterRemoved::class,
					'parameter_renamed'               => FunctionParameterNameChanged::class,
					'parameter_typing_added'          => FunctionParameterTypingAdded::class,
					'parameter_typing_removed'        => FunctionParameterTypingRemoved::class,
					'parameter_default_added'         => FunctionParameterDefaultAdded::class,
					'parameter_default_removed'       => FunctionParameterDefaultRemoved::class,
					'parameter_default_value_changed' => FunctionParameterDefaultValueChanged::class,
					'parameter_byref_added'           => FunctionParameterByRefAdded::class,
					'parameter_byref_removed'         => FunctionParameterByRefRemoved::class,
					'parameter_variadic_added'        => FunctionParameterVariadicAdded::class,
					'parameter_variadic_removed'      => FunctionParameterVariadicRemoved::class,
				];

				foreach ($changes as $changeType => $class) {
					if ( ! $signatureResult[$changeType]) {
						continue;
					}
					if (is_a($class, FunctionOperationUnary::class, true)) {
						$data = new $class($fileAfter, $functionAfter);
					} else {
						$data = new $class($fileBefore, $functionBefore, $fileAfter, $functionAfter);
					}
					$report->addFunction($data);
				}

				// Difference in source code
				if ( ! Implementation::isSame($functionBefore->stmts, $functionAfter->stmts)) {
					$data = new FunctionImplementationChanged($fileBefore, $functionBefore, $fileAfter, $functionAfter);
					$report->addFunction($data);
				}
			}
		}

		foreach ($added as $key) {
			$fileAfter = $filesAfterKeyed[$key];
			$functionAfter = $functionsAfterKeyed[$key];

			$data = new FunctionAdded($fileAfter, $functionAfter);
			$report->addFunction($data);
		}

		return $report;
	}

	/**
	 * Compare the return type of two versions of the same function and
	 * report if it was added, removed or changed.
	 *
	 * @param \PHPSemVerChecker\Report\Report $report
	 * @param string|null                     $fileBefore
	 * @param \PhpParser\Node\Stmt\Function_  $functionBefore
	 * @param string|null                     $fileAfter
	 * @param \PhpParser\Node\Stmt\Function_  $functionAfter
	 * @return void
	 */
	protected function compareFunctionReturnType(Report $report, ?string $fileBefore, Function_ $functionBefore, ?string $fileAfter, Function_ $functionAfter): void
	{
		$returnTypeBefore = Type::get($functionBefore->returnType);
		$returnTypeAfter = Type::get($functionAfter->returnType);
		if ($returnTypeBefore === $returnTypeAfter) {
			return;
		}
		if ($returnTypeBefore === null) {
			$data = new FunctionReturnTypeAdded($fileBefore, $functionBefore, $fileAfter, $functionAfter);
		} elseif ($returnTypeAfter === null) {
			$data = new FunctionReturnTypeRemoved($fileBefore, $functionBefore, $fileAfter, $functionAfter);
		} else {
			$data = new FunctionReturnTypeChanged($fileBefore, $functionBefore, $fileAfter, $functionAfter);
		}
		$report->addFunction($data);
	}
}
