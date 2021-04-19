#!/usr/bin/php
<?php

$conf = require(__DIR__.'/config.php');

if (! is_file($config['DYNHOSTS_PATH']))
	exit(1);

if (($fh = fopen($config['DYNHOSTS_PATH'],'r')) === false)
	exit(1);

$hosts = [];
$ips = [];

while (! feof($fh))
{
	if (preg_match('|^([^\h#][^\h]+)\h+([\d.]+)\h+([\d.]+)\h+([\d]+)|',fgets($fh),$matches))
	{
		$hosts[$matches[1]] = [$matches[2],$matches[3],$matches[4]];
		$ips[$matches[2]] = $matches[1];
		$ips[$matches[3]] = $matches[1];
	}
}

if ((count($argv) === 2) && isset($hosts[$argv[1]]))
{
	$last = (int)$hosts[$argv[1]][2];
	if (($last === 0) || (time() - $last >= $config['DYNIP_VALIDITY']))
		printf('%s %s%s',$hosts[$argv[1]][0],$argv[1],PHP_EOL);
	else
		printf('%s %s%s',$hosts[$argv[1]][1],$argv[1],PHP_EOL);
	exit(0);
}
if ((count($argv) === 3) && ($argv[1] === '-A') && isset($ips[$argv[2]]))
{
	printf('Looking up status of %s%s',$argv[2],PHP_EOL);
	printf("\t%s <00> -   B <ACTIVE>\n",substr($ips[$argv[2]],0,15));
	exit(0);
}
exit(1);

/*
 * Looking up status of 192.168.1.28
	GROSSE-MERDE    <00> -         B <ACTIVE>
	GROSSE-MERDE    <20> -         B <ACTIVE>
	WORKGROUP       <00> - <GROUP> B <ACTIVE>
 */
