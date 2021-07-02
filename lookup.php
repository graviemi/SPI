#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\dynhosts,
	backup\conf;

conf::load(require __DIR__.'/config.php');

if ((count($argv) === 3) && ($argv[1] === '-A'))
{
	$name = dynhosts::name($argv[2]);
	if ($name !== false)
	{
		printf('Looking up status of %s%s',$argv[2],PHP_EOL);
//		printf("\t%s <00> -   B <ACTIVE>\n",substr($name,0,15));
		printf("\t%s <00> -   B <ACTIVE>\n",$name);
		exit(0);
	}
	exit(1);
}

if (($ip = dynhosts::ip($argv[1] ?? '')) === false)
	exit(1);
printf('%s %s%s',$ip,$argv[1],PHP_EOL);
