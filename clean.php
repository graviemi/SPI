#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\dynhosts,
	backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/config.php');

$hosts_list = backuppc::list_hosts();

$used = [];
foreach ($hosts_list as $backup_id)
	$used[$backup_id] = 0;

print_r($used);

dynhosts::clean($used);

$root = conf::get('BACKUPPC_CONF_PATH').'/pc';
$catalog = scandir($root);
foreach ($catalog as $name)
{
	if (is_file($root.'/'.$name)
		&& (((substr($name,-3) === '.pl') && (! isset($used[substr($name,0,-3)])))
			|| ((substr($name,-7) === '.pl.old') && (! isset($used[substr($name,0,-7)])))))
	{
		printf("suppression fichier %s\n",$name);
		unlink($root.'/'.$name);
	}
}
