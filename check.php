#!/usr/bin/php
<?php

if ($argc !== 2)
{
	echo 'check.php : nombre d\'arguments incorrectes.'.PHP_EOL;
	exit(1);
}

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\conf,
	backup\quota,
	tools\template,
	tools\str;

conf::load(require __DIR__.'/config.php');
lang::load(require __DIR__.'/languages/'._bootstrap::$lang.'.php');

$data = quota::get($argv[1]);

if (($size = $data[0]) > conf::get('MAX_QUOTA'))
{
	printf('Taille : %s octets. Quota de l\'utilisateur %s dépassé. Sauvegarde annulée.%s',$size,$argv[1],PHP_EOL);
	if (($data === null) || ((time() - $data[1]) > conf::get('REMINDER_SECONDS')))
	{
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
		ldap_set_option($ldap,LDAP_OPT_PROTOCOL_VERSION,3);
		$headers = [];
		$headers[] = 'MIME-Version: 1.0';
		$headers[] = 'Content-type: text/plain; charset=utf-8';
		$headers[] = 'Content-Transfer-Encoding: 8bit';
		$headers[] = sprintf('From: %s%s',conf::get('EMAIL_FROM'),conf::get('EMAIL_DOMAIN'));
		$headers[] = sprintf('Bcc: Admin %s <%s%s>',conf::get('SERVER_NAME'),conf::get('EMAIL_FROM'),conf::get('EMAIL_DOMAIN'));
		$message = new template(__DIR__.'/message-quota-epuise.php',conf::data());
		$message['max_fr'] = str::human_size(conf::get('MAX_QUOTA'),2,'fr');
		$message['max_en'] = str::human_size(conf::get('MAX_QUOTA'),2,'en');
		$message['size_fr'] = str::human_size($size,2,'fr');
		$message['size_en'] = str::human_size($size,2,'en');
		if (! mail(strtolower($data[0]['mail'][0]),'=?utf-8?Q?'.quoted_printable_encode(lang::uf('overquota')).'?=',(string)$message, implode("\r\n", $headers),sprintf('-f%s%s',conf::get('EMAIL_FROM'),conf::get('EMAIL_DOMAIN'))))
			throw new exception('envoi d\'email impossible');
		quota::set_last($argv[1]);
	}
	exit(2);
}
exit(0);