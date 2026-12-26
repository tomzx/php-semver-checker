<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Console\Command;

use PHPSemVerChecker\Impact\ImpactAnalyzer;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ImpactCommand extends ReportCommand
{
	protected function configure()
	{
		$this
			->setName('impact')
			->setDescription('Determine which changes from a compare JSON report require action in a project')
			->setDefinition(array_merge([
				new InputArgument('source', InputArgument::REQUIRED, 'The project directory to inspect for impact'),
				new InputArgument('compare-results', InputArgument::REQUIRED, 'The JSON file produced by compare --to-json'),
			], $this->getReportInputOptions()));
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$analyzer = new ImpactAnalyzer();
		$report = $analyzer->analyze(
			(string) $input->getArgument('source'),
			(string) $input->getArgument('compare-results')
		);

		$this->outputReport($report, $output);

		return 0;
	}
}
