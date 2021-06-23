<?php

$config = require __DIR__.'/http/config.php';

foreach ($config as $name => $value)
{
	if (! is_array($value))
		printf('%s="%s"%s',$name,$value,PHP_EOL);
}
