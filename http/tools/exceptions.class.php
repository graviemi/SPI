<?php

namespace tools;

abstract class exceptions extends \exception
{
	public function __construct(string $string,...$args)
	{
		if (count($args) === 0)
			parent::__construct($string);
		else
			parent::__construct(vsprintf($string,$args));
	}
}
