#!/usr/bin/php
<?php

if ($argc !== 3)
{
	echo 'check_quota.php : nombre d\'arguments incorrectes.'.PHP_EOL;
	exit(-1);
}

if (strncmp($argv[1].'_', $argv[2], strlen($argv[1]) + 1) !== 0)
{
	echo 'l\'utilisateur de correspond pas à la sauvegarde.'.PHP_EOL;
	exit(-2);
}

require __DIR__.'/http/bootstrap.php';

_bootstrap::init();

use backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/http/config.php');
if (($size = backuppc::quota($argv[1])) > conf::get('MAX_QUOTA'))
{
	printf('Taille : %s octets. Quota de l\'utilisateur %s dépassé. Sauvegarde annulée.%s',$size,$argv[1],PHP_EOL);
	exit(-3);
}
exit(0);