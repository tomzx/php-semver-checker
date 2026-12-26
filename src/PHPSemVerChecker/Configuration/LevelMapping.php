<?php
declare(strict_types=1);

namespace PHPSemVerChecker\Configuration;

use PHPSemVerChecker\SemanticVersioning\Level;

class LevelMapping
{
	/**
	 * @var array
	 */
	public static $mapping = [
		'V001' => Level::MAJOR,
		'V002' => Level::MAJOR,
		'V003' => Level::MINOR,
		'V004' => Level::PATCH,
		'V005' => Level::MAJOR,
		'V006' => Level::MAJOR,
		'V007' => Level::MAJOR,
		'V008' => Level::MAJOR,
		'V009' => Level::MAJOR,
		'V010' => Level::MAJOR,
		'V011' => Level::MAJOR,
		'V012' => Level::MAJOR,
		'V013' => Level::MAJOR,
		'V014' => Level::MINOR,
		'V015' => Level::MAJOR,
		'V016' => Level::MAJOR,
		'V017' => Level::MINOR,
		'V018' => Level::PATCH,
		'V019' => Level::MAJOR,
		'V020' => Level::MAJOR,
		'V021' => Level::MINOR,
		'V022' => Level::PATCH,
		'V023' => Level::PATCH,
		'V024' => Level::PATCH,
		'V025' => Level::PATCH,
		'V026' => Level::PATCH,
		'V027' => Level::PATCH,
		'V028' => Level::PATCH,
		'V029' => Level::PATCH,
		'V030' => Level::PATCH,
		'V031' => Level::PATCH,
		'V032' => Level::MINOR,
		'V033' => Level::MAJOR,
		'V034' => Level::MAJOR,
		'V035' => Level::MAJOR,
		'V036' => Level::MAJOR,
		'V037' => Level::MAJOR,
		'V038' => Level::MAJOR,
		'V039' => Level::MAJOR,
		'V040' => Level::MAJOR,
		'V041' => Level::MAJOR,
		'V042' => Level::MAJOR,
		'V043' => Level::MAJOR,
		'V044' => Level::MAJOR,
		'V045' => Level::MAJOR,
		'V046' => Level::MINOR,
		'V047' => Level::MAJOR,
		'V048' => Level::MAJOR,
		'V049' => Level::MAJOR,
		'V050' => Level::MAJOR,
		'V052' => Level::PATCH,
		'V053' => Level::PATCH,
		'V054' => Level::PATCH,
		'V055' => Level::MAJOR,
		'V056' => Level::MAJOR,
		'V057' => Level::MAJOR,
		'V058' => Level::MAJOR,
		'V059' => Level::MAJOR,
		'V060' => Level::PATCH,
		'V061' => Level::PATCH,
		'V062' => Level::PATCH,
		'V063' => Level::PATCH,
		'V064' => Level::PATCH,
		'V065' => Level::PATCH,
		'V066' => Level::PATCH,
		'V067' => Level::PATCH,
		'V068' => Level::MAJOR,
		'V069' => Level::MAJOR,
		'V070' => Level::MINOR,
		'V071' => Level::MINOR,
		'V072' => Level::MAJOR,
		'V073' => Level::MINOR,
		'V074' => Level::MAJOR,
		'V075' => Level::MAJOR,
		'V076' => Level::MAJOR,
		'V077' => Level::MINOR,
		'V078' => Level::MAJOR,
		'V079' => Level::MAJOR,
		'V080' => Level::MAJOR,
		'V081' => Level::MINOR,
		'V082' => Level::MAJOR,
		'V083' => Level::MAJOR,
		'V084' => Level::PATCH,
		'V085' => Level::MAJOR,
		'V086' => Level::MAJOR,
		'V087' => Level::PATCH,
		'V088' => Level::MAJOR,
		'V089' => Level::MAJOR,
		'V090' => Level::PATCH,
		'V091' => Level::MINOR,
		'V092' => Level::MINOR,
		'V093' => Level::PATCH,
		'V094' => Level::MAJOR,
		'V095' => Level::MAJOR,
		'V096' => Level::PATCH,
		'V097' => Level::MAJOR,
		'V098' => Level::MAJOR,
		'V099' => Level::PATCH,
		'V100' => Level::MAJOR,
		'V101' => Level::MAJOR,
		'V102' => Level::MAJOR,
		'V103' => Level::MAJOR,
		'V104' => Level::MAJOR,
		'V105' => Level::MAJOR,
		'V106' => Level::MAJOR,
		'V107' => Level::MAJOR,
		'V108' => Level::MAJOR,
		'V109' => Level::MINOR,
		'V110' => Level::MINOR,
		'V111' => Level::MINOR,
		'V112' => Level::MAJOR,
		'V113' => Level::MAJOR,
		'V114' => Level::MAJOR,
		'V115' => Level::MAJOR,
		'V116' => Level::MAJOR,
		'V117' => Level::MAJOR,
		'V118' => Level::MAJOR,
		'V119' => Level::PATCH,
		'V120' => Level::PATCH,
		'V121' => Level::MAJOR,
		'V122' => Level::PATCH,
		'V123' => Level::PATCH,
		'V124' => Level::MINOR,
		'V125' => Level::PATCH,
		'V126' => Level::PATCH,
		'V127' => Level::MINOR,
		'V128' => Level::MINOR,
		'V129' => Level::PATCH,
		'V130' => Level::MAJOR,
		'V131' => Level::PATCH,
		'V132' => Level::PATCH,
		'V133' => Level::MINOR,
		'V134' => Level::PATCH,
		'V135' => Level::PATCH,
		'V150' => Level::PATCH,
		'V151' => Level::PATCH,
		'V152' => Level::PATCH,
		'V153' => Level::PATCH,
		'V154' => Level::PATCH,
		'V155' => Level::PATCH,
		'V156' => Level::PATCH,
		'V157' => Level::PATCH,
		'V158' => Level::PATCH,
		'V159' => Level::PATCH,
		'V160' => Level::PATCH,
		'V136' => Level::MAJOR,
		'V137' => Level::MINOR,
		'V138' => Level::MAJOR,
		'V139' => Level::MAJOR,
		'V140' => Level::MINOR,
		'V141' => Level::MAJOR,
		'V142' => Level::MAJOR,
		'V143' => Level::MINOR,
		'V144' => Level::MAJOR,
		'V145' => Level::MAJOR,
		'V146' => Level::MINOR,
		'V147' => Level::MAJOR,
		'V148' => Level::MAJOR,
		'V149' => Level::MINOR,
		'V161' => Level::MAJOR,
		'V162' => Level::MINOR,
		'V163' => Level::MAJOR,
		'V164' => Level::MINOR,
		'V165' => Level::MAJOR,
		'V166' => Level::MINOR,
		'V167' => Level::MAJOR,
		'V168' => Level::MAJOR,
		'V169' => Level::MAJOR,
		'V170' => Level::MAJOR,
		'V171' => Level::MAJOR,
		'V172' => Level::MAJOR,
		'V173' => Level::MAJOR,
		'V174' => Level::MINOR,
		'V175' => Level::MAJOR,
		'V176' => Level::MINOR,
		'V177' => Level::MAJOR,
		'V178' => Level::MINOR,
		'V179' => Level::MAJOR,
		'V180' => Level::MINOR,
		'V181' => Level::MAJOR,
		'V182' => Level::MINOR,
		'V183' => Level::MAJOR,
		'V184' => Level::MAJOR,
		'V185' => Level::MINOR,
		'V186' => Level::MAJOR,
		'V187' => Level::PATCH,
		'V188' => Level::PATCH,
		'V189' => Level::MAJOR,
		'V190' => Level::MAJOR,
		'V191' => Level::MAJOR,
		'V192' => Level::MAJOR,
		'V193' => Level::MAJOR,
		'V194' => Level::MAJOR,
		'V242' => Level::MINOR,
		'V243' => Level::MINOR,
		'V195' => Level::MAJOR,
		'V196' => Level::MINOR,
		'V197' => Level::MAJOR,
		'V198' => Level::MINOR,
		'V199' => Level::MAJOR,
		'V200' => Level::MINOR,
		'V201' => Level::MAJOR,
		'V202' => Level::MAJOR,
		'V203' => Level::PATCH,
		'V204' => Level::MAJOR,
		'V205' => Level::MAJOR,
		'V206' => Level::PATCH,
		'V207' => Level::MAJOR,
		'V208' => Level::MAJOR,
		'V209' => Level::MINOR,
		'V210' => Level::MINOR,
		'V211' => Level::MAJOR,
		'V212' => Level::MAJOR,
		'V213' => Level::MAJOR,
		'V214' => Level::MAJOR,
		'V215' => Level::MINOR,
		'V216' => Level::MAJOR,
		'V217' => Level::MINOR,
		'V218' => Level::MAJOR,
		'V219' => Level::MAJOR,
		'V220' => Level::MAJOR,
		'V221' => Level::MAJOR,
		'V222' => Level::MAJOR,
		'V223' => Level::MAJOR,
		'V224' => Level::MAJOR,
		'V225' => Level::MAJOR,
		'V226' => Level::MAJOR,
		'V227' => Level::MAJOR,
		'V228' => Level::MAJOR,
		'V229' => Level::MAJOR,
		'V230' => Level::MAJOR,
		'V231' => Level::MAJOR,
		'V232' => Level::MAJOR,
		'V233' => Level::MAJOR,
		'V234' => Level::MINOR,
		'V235' => Level::MAJOR,
		'V236' => Level::MINOR,
		'V237' => Level::MAJOR,
		'V238' => Level::MAJOR,
		'V239' => Level::MAJOR,
		'V240' => Level::MINOR,
		'V241' => Level::MAJOR,
		'V244' => Level::MAJOR,
		'V245' => Level::MAJOR,
		'V246' => Level::MAJOR,
		'V247' => Level::MAJOR,
		'V248' => Level::MAJOR,
		'V249' => Level::MAJOR,
		'V250' => Level::MAJOR,
		'V251' => Level::MAJOR,
		'V252' => Level::MINOR,
		'V253' => Level::PATCH,
		'V254' => Level::PATCH,
		'V255' => Level::PATCH,
		'V256' => Level::PATCH,
		'V257' => Level::PATCH,
		'V258' => Level::PATCH,
		'V259' => Level::PATCH,
		'V260' => Level::PATCH,
		'V261' => Level::PATCH,
		'V262' => Level::PATCH,
		'V263' => Level::PATCH,
		'V264' => Level::PATCH,
		'V265' => Level::PATCH,
		'V266' => Level::PATCH,
		'V267' => Level::PATCH,
	];

	/**
	 * @var array
	 */
	protected static $baseMapping;
	/**
	 * @var array<string, array<string, int>>
	 */
	protected static $fileMapping = [];

	/**
	 * @param string      $code
	 * @param string|null $location
	 * @return int
	 */
	public static function getLevelForCode(string $code, ?string $location = null): int
	{
		$level = static::$mapping[$code];
		if ($location !== null && static::$fileMapping !== []) {
			foreach (static::$fileMapping as $pattern => $overrides) {
				if (preg_match($pattern, $location) === 1 && isset($overrides[$code])) {
					$level = $overrides[$code];
				}
			}
		}
		return $level;
	}

	/**
	 * @param array $mapping
	 */
	public static function setOverrides(array $mapping)
	{
		if (static::$baseMapping === null) {
			static::$baseMapping = static::$mapping;
		}
		static::$mapping = static::$baseMapping;
		foreach ($mapping as $code => $level) {
			static::$mapping[$code] = $level;
		}
	}

	/**
	 * @param array<string, array<string, int>> $mapping
	 */
	public static function setFileOverrides(array $mapping)
	{
		static::$fileMapping = $mapping;
	}

	/**
	 * @return bool
	 */
	public static function hasFileOverrides(): bool
	{
		return static::$fileMapping !== [];
	}
}
