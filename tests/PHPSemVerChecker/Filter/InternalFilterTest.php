<?php

namespace PHPSemVerChecker\Test\Filter;

use PhpParser\Comment\Doc;
use PhpParser\Node\Stmt\Class_;
use PHPSemVerChecker\Filter\InternalFilter;
use PHPSemVerChecker\Test\TestCase;

class InternalFilterTest extends TestCase
{
	public function testDetectsInternalTagInDocComment()
	{
		$node = new Class_('Tmp');
		$this->assertFalse(InternalFilter::isInternal($node));

		$node->setDocComment(new Doc("/**\n * @internal\n */"));
		$this->assertTrue(InternalFilter::isInternal($node));
	}

	public function testIgnoresTextThatIsNotInternalTag()
	{
		$node = new Class_('Tmp');
		$node->setDocComment(new Doc('/** This is an internal class with an @api tag. */'));
		$this->assertFalse(InternalFilter::isInternal($node));

		$node->setDocComment(new Doc('/** @internal-api */'));
		$this->assertFalse(InternalFilter::isInternal($node));
	}

	public function testFilterRemovesInternalNodes()
	{
		$public = new Class_('PublicClass');
		$internal = new Class_('InternalClass');
		$internal->setDocComment(new Doc('/** @internal */'));

		$filtered = InternalFilter::filter([
			'public'   => $public,
			'internal' => $internal,
		]);

		$this->assertSame(['public' => $public], $filtered);
	}
}
