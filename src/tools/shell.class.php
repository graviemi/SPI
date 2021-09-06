<?php

namespace tools;

class shell
{
	public static function escape_single_quoted(string $string) : string
	{
		return str_replace('\'','\'"\'"\'',$string);
	}
}