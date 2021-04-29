#!/usr/bin/php
<?php

$conf = require(__DIR__.'/config.php');

if (! is_file($config['DYNHOSTS_PATH']))
	exit(1);

if (($fh = fopen($config['DYNHOSTS_PATH'],'r')) === false)
	exit(1);

$find_name = ((count($argv) === 3) && ($argv[1] === '-A'));

while (! feof($fh))
{
	if (preg_match('|^([^\h#][^\h]+)\h+([\d.]+)\h+([\d.]+)\h+([\d]+)|',fgets($fh),$matches))
	{
		if ($find_name && (($matches[2] === $argv[2]) || ($matches[3] === $argv[2])))
		{
			printf('Looking up status of %s%s',$argv[2],PHP_EOL);
			printf("\t%s <00> -   B <ACTIVE>\n",substr($matches[1],0,15));
			exit(0);
		}
		if ((! $find_name) && ($matches[1] === $argv[1]))
		{
			$last = (int)$matches[4];
			if (($last === 0) || (time() - $last >= $config['DYNIP_VALIDITY']))
				printf('%s %s%s',$matches[2],$matches[1],PHP_EOL);
			else
				printf('%s %s%s',$matches[3],$matches[1],PHP_EOL);
			exit(0);
		}
	}
}
exit(1);
