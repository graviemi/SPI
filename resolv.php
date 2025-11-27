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
	printf("Looking up status of %s\n",$argv[2]);
	if ($ip === null)
	{
		printf("No reply from %s\n",$argv[2]);
		exit(1);
	}
	printf("\t%s <00> -   B <ACTIVE>\n",$ip['backup_id']);
	exit(0);
}

$db = _bootstrap::new_rw_db();
if (($ip = network::resolvBPC($argv[1] ?? '',false,true)) === null)
{
	$db->update_backup_status($argv[1],db::STATUS_NOIP);
	$db->close();
	printf("name_query failed to find name %s\n",$argv[1]);
	exit(1);
}
$db->update_backup_status($argv[1],db::STATUS_OK);
$db->close();
printf('%s %s%s',$ip,$argv[1],PHP_EOL);
