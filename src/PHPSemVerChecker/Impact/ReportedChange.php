<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Impact;

use PHPSemVerChecker\Operation\Operation;
use PHPSemVerChecker\SemanticVersioning\Level;

class ReportedChange extends Operation
{
	/**
	 * @var int
	 */
	private $level;
	/**
	 * @var string
	 */
	private $location;
	/**
	 * @var int
	 */
	private $line;

	/**
	 * @param array $change
	 */
	public function __construct(array $change)
	{
		$this->code = (string) ($change['code'] ?? '');
		$this->reason = (string) ($change['reason'] ?? '');
		$this->target = (string) ($change['target'] ?? '');
		$this->location = (string) ($change['location'] ?? '');
		$this->line = (int) ($change['line'] ?? 0);
		$this->level = Level::fromString((string) ($change['level'] ?? 'PATCH'));
	}

	public function getLevel(): int
	{
		return $this->level;
	}

	public function getLocation(): string
	{
		return $this->location;
	}

	public function getLine(): int
	{
		return $this->line;
	}
}
