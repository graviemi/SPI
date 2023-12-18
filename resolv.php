#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();

if ((count($argv) === 3) && ($argv[1] === '-A'))
{
	$db = _bootstrap::new_ro_db();
	$ip = $db->ip($argv[2]);
	$db->close();
	if ($ip !== null)
	{
		printf('Looking up status of %s%s',$argv[2],PHP_EOL);
//		printf("\t%s <00> -   B <ACTIVE>\n",substr($name,0,15));
		printf("\t%s <00> -   B <ACTIVE>\n",$ip['backup_id']);
		exit(0);
	}
	exit(1);
}

if (($ip = network::resolv($argv[1] ?? '',false,true)) === null)
	exit(1);
$db = _bootstrap::new_rw_db();
$db->remove_dynamic_ips($argv[1]);
$db->close();
printf('%s %s%s',$ip,$argv[1],PHP_EOL);
