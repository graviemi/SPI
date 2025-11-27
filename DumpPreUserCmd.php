#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();

use tools\template,
	tools\str;

$db = _bootstrap::new_ro_db();
if (($user = $db->user($argv[1])) === null)
	throw new exception('DumpPreUserCmd : user unknown "%s"',$argv[1]);
$db->close();

if (isset($argv[2]) && (! file_exists($filename = sprintf('%s/pc/%s.excludes.txt',_bootstrap::get('BACKUPPC_CONF_PATH'),$argv[2]))))
	touch($filename);

$db = _bootstrap::new_rw_db();
if ($user['quota'] > $user['max_quota'])
{
	$db->update_backup_status($argv[1],db::STATUS_QUOTA);
	$db->close();
	error_log(sprintf('%s : Quota de l\'utilisateur %s dépassé (%s / %s). Sauvegarde annulée'.PHP_EOL,date('d/m/Y H:i:s'),$argv[1],str::human_size($user['quota']),str::human_size($user['max_quota'])),3,_bootstrap::get('BACKUPPC_CONF_PATH').'/quotas.log');
	if ((time() - $user['message_time']) > _bootstrap::get('REMINDER_SECONDS'))
	{
		error_log(sprintf('    %s : envoi de message.'.PHP_EOL,$argv[1]),3,_bootstrap::get('BACKUPPC_CONF_PATH').'/quotas.log');
		if (($ldap = ldap_connect(_bootstrap::get('LDAP_URI'))) === false)
			throw new exception('connexion serveur ldap impossible');
		if (($result = ldap_search($ldap,_bootstrap::get('LDAP_BASE'),sprintf(_bootstrap::get('LDAP_REQUEST'),strtolower($argv[1])),['mail'])) === false)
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
		$headers[] = sprintf('From: %s%s',_bootstrap::get('EMAIL_FROM'),_bootstrap::get('EMAIL_DOMAIN'));
		$headers[] = sprintf('Bcc: Admin %s <%s%s>',_bootstrap::get('SERVER_NAME'),_bootstrap::get('EMAIL_ADMIN'),_bootstrap::get('EMAIL_DOMAIN'));
		if (is_readable(__DIR__.'/message-quota-epuise.local.php'))
			$message = new template(__DIR__.'/message-quota-epuise.local.php',_bootstrap::configuration());
		else	
			$message = new template(__DIR__.'/message-quota-epuise.php',_bootstrap::configuration());
		$message['max_fr'] = str::human_size($user['max_quota'],2,'fr');
		$message['max_en'] = str::human_size($user['max_quota'],2,'en');
		$message['size_fr'] = str::human_size($user['quota'],2,'fr');
		$message['size_en'] = str::human_size($user['quota'],2,'en');
		if (! mail(strtolower($data[0]['mail'][0]),'=?utf-8?Q?'.quoted_printable_encode('BackupPC Quota exeeded. Quota dépassé.').'?=',(string)$message, implode("\r\n", $headers),sprintf('-f%s%s',_bootstrap::get('EMAIL_ADMIN'),_bootstrap::get('EMAIL_DOMAIN'))))
			throw new exception('envoi d\'email impossible');
		error_log(sprintf('    %s : message envoyé.'.PHP_EOL,$argv[1]),3,_bootstrap::get('BACKUPPC_CONF_PATH').'/quotas.log');
		$db = _bootstrap::new_rw_db();
		$db->update_message_time($argv[1],time());
		$db->close();
	}
	exit(2);
}
$db->update_backup_status($argv[1],db::STATUS_OK);
$db->close();
exit(0);