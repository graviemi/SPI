#!/usr/bin/php
<?php

if ($argc !== 2)
{
	echo 'check.php : nombre d\'arguments incorrectes.'.PHP_EOL;
	exit(1);
}

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/config.php');
if (($size = backuppc::quota($argv[1])) > conf::get('MAX_QUOTA'))
{
	printf('Taille : %s octets. Quota de l\'utilisateur %s dépassé. Sauvegarde annulée.%s',$size,$argv[1],PHP_EOL);
	exit(2);
}
exit(0);