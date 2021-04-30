#!/usr/bin/php
<?php

$conf = require(__DIR__.'/config.php');

/*if (! is_file($conf['DYNHOSTS_PATH']))
	exit(1);

if (($fh = fopen($conf['DYNHOSTS_PATH'],'r')) === false)
	exit(1);*/

if ((count($argv) === 3) && ($argv[1] === '-A'))
{
	if (($dbh = dba_open($conf['DYNHOSTS_PATH'].'.ip.db4','rd','db4')) === false)
		throw new Exception(sprintf('impossible d\'ouvrir la base d\'adress dynamique : \'%s.ip.db4\'',$conf['DYNHOSTS_PATH']));
	$name = dba_fetch($argv[2],$dbh);
	dba_close($dbh);
	if ($name !== false)
	{
		printf('Looking up status of %s%s',$argv[2],PHP_EOL);
		printf("\t%s <00> -   B <ACTIVE>\n",substr($name,0,15));
		exit(0);
	}
	exit(1);
}
else
{
	if (($dbh = dba_open($conf['DYNHOSTS_PATH'].'.host.db4','rd','db4')) === false)
		throw new Exception(sprintf('impossible d\'ouvrir la base d\'adress dynamique : \'%s.host.db4\'',$conf['DYNHOSTS_PATH']));
	$line =dba_fetch($argv[1],$dbh);
	dba_close($dbh);
	if ($line !== false)
	{
		$data = unserialize($line);
		if (($data[2] === 0) || (time() - $data[2] >= $config['DYNIP_VALIDITY']))
			printf('%s %s%s',$data[0],$argv[1],PHP_EOL);
		else
			printf('%s %s%s',$data[1],$argv[1],PHP_EOL);
		exit(0);
	}
	exit(1);
}


/*while (! feof($fh))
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
exit(1);*/
