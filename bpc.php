#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\backuppc,
	backup\dynhosts,
	backup\quota,
	backup\conf,
	backup\network,
	tools\fs;

conf::load(require __DIR__.'/config.php');

$commands = [
	'list' => [2,'Liste des comptes de sauvegarde','list'],
	'check' => [2,'Vérification des comptes de sauvegarde','check'],
	'remove' => [3,'Suppression de compte de sauvergarde','remove <identifiant de sauvegarde>'],
	'status' => [3,'Statut de la sauvegarde automatique du compte','status <identifiant de sauvegarde>'],
];

function usage()
{
	global $commands;
	echo 'Programme de gestion pour BackupPC'.PHP_EOL;
	printf('Usage : %s <commande>'.PHP_EOL,basename(__FILE__));
	echo 'liste des commandes :'.PHP_EOL;
	foreach ($commands as $name => $data)
		printf('% 11s : %s'.PHP_EOL,$name,$data[1]);
	exit(1);
}

function usage_command(string $name)
{
	global $commands;
	printf('%s : %s'.PHP_EOL,$name,$commands[$name][1]);
	printf('Usage : %s %s'.PHP_EOL,basename(__FILE__),$commands[$name][2]);
	exit(1);
}

function command_status()
{
	global $argv;
	$status = backuppc::get_status($argv[2]);
	printf('                     statut : %s'.PHP_EOL,$status['state']);
	printf('dernière sauvegarde réussie : %s'.PHP_EOL,(isset($status['lastGoodBackupTime']))?strftime('%A %e %B %Y à %kh%M',$status['lastGoodBackupTime']):'jamais.');
	printf('             nombre d\'échec : %s'.PHP_EOL,$status['deadCnt']);
}

function command_remove()
{
	global $argv;
	backuppc::hosts_remove($argv[2]);
	dynhosts::remove($argv[2]);
	$root = conf::get('BACKUPPC_CONF_PATH').'/pc';
	if (is_file($root.'/'.$argv[2].'.pl'))
		unlink($root.'/'.$argv[2].'.pl');
	if (is_file($root.'/'.$argv[2].'.pl.old'))
		unlink($root.'/'.$argv[2].'.pl.old');
	fs::remove(conf::get('BACKUPPC_TOP_PATH').'/pc/'.$argv[2]);
}

function command_list()
{
	global $argv;
	$hosts = backuppc::hosts_list();
	$ips = dynhosts::hosts_list();
	printf('% 40s % 15s % 15s % 30s'.PHP_EOL,'Identifiant','IP statique','IP dynamique','Utilisateur');
	echo '-------------------------------------------------------------------------------------------------------'.PHP_EOL;
	foreach ($hosts as $data)
		printf('% 40s % 15s % 15s % 30s'.PHP_EOL,$data[1],$ips[$data[1]][0],$ips[$data[1]][1],$ips[$data[1]][3]);
}

function command_check()
{
	global $argv;
	$hosts = backuppc::hosts_list();
	$ips = dynhosts::hosts_list();
	printf('% 40s % 15s % 10s % 10s % 10s % 10s'.PHP_EOL,'Identifiant','IP','Ping','TCP 22','ssh','rsync');
	echo '-------------------------------------------------------------------------------------------------------'.PHP_EOL;
	foreach ($hosts as $data)
	{
		$version = '-';
		$ping = network::check_ping($ips[$data[1]][0]);
		$tcp22 = $ping && network::check_tcp($ips[$data[1]][0],22);
		$ssh = $tcp22 && (network::check_ssh_rsync($ips[$data[1]][0],$ips[$data[1]][3],$version,[['-i',conf::get('BACKUPPC_CONF_PATH').'/.ssh/id_rsa'],['-o','PasswordAuthentication=no']]) !== 255);
		printf('% 40s % 15s % 10s % 10s % 10s % 10s'.PHP_EOL,$data[1],$ips[$data[1]][0],($ping)?'oui':'non',($tcp22)?'oui':'non',($ssh)?'oui':'non',$version);
	}
}

if ($argc === 1)
	usage();

$command = $argv[1];
if (isset($commands[$command]))
{
	if ($argc === $commands[$command][0])
	{
		$function = sprintf('command_%s',$command);
		$function();
	}
	else
		usage_command($command);
}
