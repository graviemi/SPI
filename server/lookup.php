#!/usr/bin/php
<?php

require __DIR__.'/http/bootstrap.php';

_bootstrap::init();

use backup\dynhosts,
	backup\conf;

conf::load(require __DIR__.'/http/config.php');

if ((count($argv) === 3) && ($argv[1] === '-A'))
{
	$name = dynhosts::name($argv[2]);
	error_log(sprintf('get name %s : %s ppid=%s result=%s%s',date('Y-m-d-H-i-s',time()),$argv[2],posix_getppid(),$name,PHP_EOL),3,'/etc/backuppc/ppid.txt');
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
{
	error_log(sprintf('error get ip %s : %s ppid=%s%s',date('Y-m-d-H-i-s',time()),$argv[1],posix_getppid(),PHP_EOL),3,'/etc/backuppc/ppid.txt');
	exit(1);
}
error_log(sprintf('get ip %s : %s ppid=%s result=%s%s',date('Y-m-d-H-i-s',time()),$argv[1],posix_getppid(),$ip,PHP_EOL),3,'/etc/backuppc/ppid.txt');
printf('%s %s%s',$ip,$argv[1],PHP_EOL);
