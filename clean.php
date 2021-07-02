#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\dynhosts,
	backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/config.php');

$hosts_list = backuppc::read_hosts();

$used = [];
foreach ($hosts_list as $backup_id)
	$used[$backup_id] = 0;

print_r($used);

$dynhosts_list = dynhosts::list_hosts();

$useless = [];
foreach ($dynhosts_list as $backup_id => $data)
{
	if (! isset($used[$backup_id]))
		$useless[$backup_id] = $data;
}

print_r($useless);

$hosts = dynhosts::get_hosts_db();
$ips = dynhosts::get_ips_db();
foreach ($useless as $name => $data)
{
	printf("suppression entrées %s, %s, %s\n",$name,$data[0],$data[1]);
	$hosts->remove($name);
	if ($data[0] !== null) $ips->remove($data[0]);
	if ($data[1] !== null) $ips->remove($data[1]);
}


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
