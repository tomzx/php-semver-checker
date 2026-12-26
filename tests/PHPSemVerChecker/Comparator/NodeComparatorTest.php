<?php

namespace PHPSemVerChecker\Test\Comparator;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PHPSemVerChecker\Comparator\Node;
use PHPSemVerChecker\Test\TestCase;

class NodeComparatorTest extends TestCase
{
	public function testIdenticalScalarNodes()
	{
		$this->assertTrue(Node::isEqual(new String_('test'), new String_('test')));
	}

	public function testDifferentScalarNodes()
	{
		$this->assertFalse(Node::isEqual(new String_('test'), new String_('other')));
	}

	public function testIdenticalArrayNodes()
	{
		$nodeA = new Array_([new ArrayItem(new String_('*'))]);
		$nodeB = new Array_([new ArrayItem(new String_('*'))]);

		$this->assertTrue(Node::isEqual($nodeA, $nodeB));
	}

	public function testArrayNodesWithDifferentValues()
	{
		$nodeA = new Array_([new ArrayItem(new String_('*'))]);
		$nodeB = new Array_([new ArrayItem(new String_('id'))]);

		$this->assertFalse(Node::isEqual($nodeA, $nodeB));
	}

	public function testArrayNodesWithDifferentLengths()
	{
		$nodeA = new Array_([new ArrayItem(new String_('*'))]);
		$nodeB = new Array_([new ArrayItem(new String_('*')), new ArrayItem(new String_('id'))]);

		$this->assertFalse(Node::isEqual($nodeA, $nodeB));
	}

	public function testIdenticalNestedArrayNodes()
	{
		$nodeA = new Array_([new ArrayItem(new Array_([new ArrayItem(new Variable('id'))]))]);
		$nodeB = new Array_([new ArrayItem(new Array_([new ArrayItem(new Variable('id'))]))]);

		$this->assertTrue(Node::isEqual($nodeA, $nodeB));
	}

	public function testNestedArrayNodesWithDifferentValues()
	{
		$nodeA = new Array_([new ArrayItem(new Array_([new ArrayItem(new Variable('id'))]))]);
		$nodeB = new Array_([new ArrayItem(new Array_([new ArrayItem(new Variable('other'))]))]);

		$this->assertFalse(Node::isEqual($nodeA, $nodeB));
	}
}
