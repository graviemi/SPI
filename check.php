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
	backup\conf,
	tools\template,
	tools\str;

error_log('check'.PHP_EOL,3,__DIR__.'/dump.log');

conf::load(require __DIR__.'/config.php');
if (($size = backuppc::quota($argv[1])) > conf::get('MAX_QUOTA'))
{
	error_log(sprintf('quota depassé:%d'.PHP_EOL,$size),3,__DIR__.'/dump.log');
	printf('Taille : %s octets. Quota de l\'utilisateur %s dépassé. Sauvegarde annulée.%s',$size,$argv[1],PHP_EOL);
	if (($ldap = ldap_connect(conf::get('LDAP_URI'))) === false)
	{
		error_log('connexion serveur ldap impossible'.PHP_EOL,3,__DIR__.'/dump.log');
		throw new exception('connexion serveur ldap impossible');
	}
	if (($result = ldap_search($ldap,conf::get('LDAP_BASE'),sprintf(conf::get('LDAP_REQUEST'),strtolower($argv[1])),['mail'])) === false)
	{
		error_log('impossible de chercher '.$argv[1].PHP_EOL,3,__DIR__.'/dump.log');
		return;
	}
	if (($data = ldap_get_entries($ldap,$result)) === false)
	{
		error_log('impossible de trouver '.$argv[1].PHP_EOL,3,__DIR__.'/dump.log');
		return;
	}
	error_log(print_r($data,true).PHP_EOL,3,__DIR__.'/dump.log');
	ldap_set_option($ldap,LDAP_OPT_PROTOCOL_VERSION,3);
	$headers = [];
	$headers[] = 'MIME-Version: 1.0';
	$headers[] = 'Content-type: text/plain; charset=utf-8';
	$headers[] = 'Content-Transfer-Encoding: 8bit';
//	$headers[] = 'Content-Transfer-Encoding: quoted-printable';
//	$headers[] = 'From: Ne pas répondre <ne-pas-repondre@univ-grenoble-alpes.fr>';
	$headers[] = 'From: Michel Gravier <michel.gravier@univ-grenoble-alpes.fr>';
	$headers[] = 'Bcc: Michel Gravier <michel.gravier@univ-grenoble-alpes.fr>';
	$message = new template(__DIR__.'/message-quota-epuise.php',conf::data());
	$message['max'] = str::human_size(conf::get('MAX_QUOTA'));
	$message['size'] = str::human_size($size);
	if (! mail(strtolower($data[0]['mail'][0]),'=?utf-8?Q?'.quoted_printable_encode('Quota de sauvegarde dépassé').'?=',(string)$message, implode("\r\n", $headers),'-fmichel.gravier@univ-grenoble-alpes.fr'))
	{
		error_log('envoi d\'email impossible'.PHP_EOL,3,__DIR__.'/dump.log');
		throw new exception('envoi d\'email impossible');
	}
	exit(2);
}
exit(0);