#!/usr/bin/php
<?php

namespace backup;

use tools\template,
	tools\dictionary;

function must_update(string $source, string $target)
{
	return (! file_exists($target))
		|| (filemtime($source) > filemtime($target));
}

function template_update(string $source, string $target)
{
	if (must_update($source,$target))
	{
		printf('Mise à jour "%s".'.PHP_EOL,$target);
		$template = new template($source,_bootstrap::configuration());
		if (file_exists($target))
			rename($target,$target.'.bak');
		return (file_put_contents($target,$template) !== false);
	}
	return false;
}

function execute(string $template,...$args)
{
	global $output;
	if (exec(vsprintf($template,$args),$output,$code) === false)
		throw new Exception('impossible d\'exécuter la commande.');
	return $code;
}

function pipe_to(string $template,string $value,...$args)
{
	if (($proc = proc_open(vsprintf($template,$args),[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,__DIR__)) === false)
		throw new Exception('impossible d\'exécuter');
	fwrite($pipes[0],$value); fclose($pipes[0]);
	$stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
	$stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
	if (proc_close($proc) !== 0)
		throw new Exception($stderr);
	return $stdout;
}

function change(string $path, int $mode, string $user, string $group)
{
	if (! file_exists($path))
		return false;
	if (! (chmod($path,$mode) && chown($path,$user) && chgrp($path,$group)))
		throw new Exception('impossible de changer le mode, le propriétaire ou le groupe');
	return true;
}

echo 'Mise à jour sauvegarde des postes individuels...'.PHP_EOL;

(posix_getuid() === 0) || exit('Ce script doit être lancé avec des droits administrateur.'.PHP_EOL);

is_file(__DIR__.'/config.php') || exit('Vous devez d\'abord créer le fichier de configuration \'config.php\'.'.PHP_EOL);

require __DIR__.'/bootstrap.php';
_bootstrap::init();

register::load(require __DIR__.'/config.php');

/*$http_key_path = sprintf('/etc/apache2/ssl/%s.key.pem',_bootstrap::get('SERVER_NAME')); 
$http_crt_path = sprintf('/etc/apache2/ssl/%s.crt.pem',_bootstrap::get('SERVER_NAME'));
if (! is_file($http_crt_path))
{
	@mkdir('/etc/apache2/ssl',0755,true);
	printf('Certificat SSL du site \'%s\' introuvable'.PHP_EOL,_bootstrap::get('SERVER_NAME'));
	if (is_file($http_key_path))
		printf('veuillez ajouter un fichier \'%s\' contenant le certificat correspondant à la clé \'%s\' au format PEM.'.PHP_EOL,$http_crt_path,$http_key_path);
	else
	{
		printf('Création de la clé \'%s\'.'.PHP_EOL,$http_key_path);
		execute('openssl genrsa -out %s 2048',$http_key_path);
		printf('Création d\'une requête de signature...'.PHP_EOL);
		$subject = '/C=FR/ST=Auvergne-Rhône-Alpes/L=Saint-Martin-d\'Hères/O=Université Grenoble Alpes/OU=OSUG/CN='._bootstrap::get('SERVER_NAME');
		execute('openssl req -new -key %s -subj "%s" -sha256 -out /etc/apache2/ssl/csr.pem',$http_key_path,$subject);
		echo PHP_EOL.'============================================================='.PHP_EOL;
		readfile('/etc/apache2/ssl/csr.pem');
		echo PHP_EOL.'============================================================='.PHP_EOL;
	}
}
change($http_key_path,0640,'root','www-data');
change($http_crt_path,0644,'root','root');*/

if ((($data = posix_getpwnam('backuppc')) !== false) && (! is_file($data['dir'].'/.ssh/id_rsa')))
{
	@mkdir($data['dir'].'/.ssh',0755,true);
	exec(sprintf('ssh-keygen -q -f %s/.ssh/id_rsa -N \'\' -t rsa -C backuppc@%s',$data['dir'],_bootstrap::get('SERVER_NAME')));
	change($data['dir'].'/.ssh',0755,'backuppc','backuppc');
	change($data['dir'].'/.ssh/id_rsa',0600,'backuppc','backuppc');
	change($data['dir'].'/.ssh/id_rsa.pub',0644,'backuppc','backuppc');
}

$ca_root = _bootstrap::get('CA_ROOT');
$crt_path = sprintf('%s/crt.pem',$ca_root);
if (! is_dir($ca_root) || (! is_file($crt_path)))
{
	echo 'génération de la CA BackupPC...'.PHP_EOL;
	@mkdir($ca_root,0750,true);
	chgrp($ca_root,'backuppc');
	$cnf_path = sprintf('%s/openssl-ca.cnf',$ca_root);
	template_update(__DIR__.'/installation/openssl-ca.cnf.php',$cnf_path);
	$key_path = sprintf('%s/key.pem',$ca_root);
	$csr_path = sprintf('%s/csr.pem',$ca_root);
	echo 'création de la clé...'.PHP_EOL;
	pipe_to('openssl genrsa -passout stdin -out %s 2048',_bootstrap::get('CA_KEY_PW'),$key_path);
	change($key_path,0640,'root','backuppc');
	echo 'création CSR...'.PHP_EOL;
	execute('openssl req -new -config %s -key %s -subj %s -sha256 -out %s',$cnf_path,$key_path,_bootstrap::get('X509_ID_PREFIX'),$csr_path);
	echo 'auto-signature...'.PHP_EOL;
	pipe_to('openssl x509 -req -passin stdin -in %s -signkey %s -sha256 -days %s -out %s',_bootstrap::get('CA_KEY_PW'),$csr_path,$key_path,_bootstrap::get('CA_VALIDITY_DAYS'),$crt_path);
	change($crt_path,0644,'root','root');
	unlink($csr_path);
	touch($ca_root.'/index');
	execute('openssl ca -config %s -gencrl -out %s/crl.pem',$cnf_path,$ca_root);
}

if (template_update(__DIR__.'/installation/backup.conf.php','/etc/apache2/sites-available/backup.conf'))
{
	echo "Mise à jour de la configuration apache.\n";
	if (! is_link('/etc/apache2/sites-enabled/backup.conf'))
		symlink('/etc/apache2/sites-available/backup.conf','/etc/apache2/sites-enabled/backup.conf');
	if (is_file($crt_path))
	{
		echo "Redémarrage apache.\n";
		exec('systemctl reload apache2.service');
		exec('systemctl status apache2.service');
	}
}

if (! is_file('/usr/sbin/websocketd'))
{
	echo "Installation websocketd.\n";
	copy(__DIR__.'/installation/websocketd','/usr/sbin/websocketd');
	change('/usr/sbin/websocketd',0755,'root','root');
}

if (template_update(__DIR__.'/installation/websocketd.service.php','/etc/systemd/system/websocketd.service'))
{
	echo "Mise en place service websocketd.\n";
	exec('systemctl daemon-reload');
	exec('systemctl enable websocketd.service');
	exec('systemctl restart websocketd.service');
	exec('systemctl status websocketd.service');
}

if (must_update(__DIR__.'/config.php',_bootstrap::get('HTTP_ROOT').'/config.php'))
{
	printf('Mise à jour "%s".'.PHP_EOL,_bootstrap::get('HTTP_ROOT').'/config.php');
	if (is_file(_bootstrap::get('HTTP_ROOT').'/config.php'))
		rename(_bootstrap::get('HTTP_ROOT').'/config.php',_bootstrap::get('HTTP_ROOT').'/config.php.bak');
	copy(__DIR__.'/config.php',_bootstrap::get('HTTP_ROOT').'/config.php');
	change(_bootstrap::get('HTTP_ROOT').'/config.php',0640,'backuppc','backuppc');
/*	printf('Mise à jour "%s".'.PHP_EOL,_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl');
	if (is_file(_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl'))
		rename(_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl',_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl.bak');
	$template = new template(__DIR__.'/installation/config.pl.php',register::data());
	if (file_put_contents(_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl',$template) === false)
		throw new Exception("Echec mise à jour.",1);
	change(_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl',0640,'backuppc','backuppc');*/
}

template_update(__DIR__.'/installation/config.pl.php',_bootstrap::get('BACKUPPC_CONF_PATH').'/config.pl');

if (template_update(__DIR__.'/installation/backuppc.service.php','/etc/systemd/system/backuppc.service'))
{
	echo "Mise en place service BackupPC.\n";
	exec('systemctl daemon-reload');
	exec('systemctl restart backuppc');
	exec('systemctl status backuppc.service');
}

if (template_update(__DIR__.'/installation/cron.php','/etc/cron.d/backuppc'))
{
	echo "Installation du cron.\n";
}

$files = [
	'bootstrap.php',
	'message-quota-epuise.php',
	'DumpPreUserCmd.php',
	'DumpPostUserCmd.php',
	'resolv.php',
	'update_quotas.php',
	'bpc.php',
	'services.php',
	'websocket.php',
	'src',
	'http',
	'languages'
];

$sources = '';
foreach ($files as $name)
	$sources .= sprintf(' %s/%s',__DIR__,$name);

$root = _bootstrap::get('HTTP_ROOT');
exec(sprintf('rsync -vrtp --delete %s %s/',$sources,$root));
chmod($root,0755);

echo "Mise à jour base de données...\n";
$sql = new db(register::db_path());
$sql->exec(file_get_contents(__DIR__.'/installation/sqlite-db.sql'));

if (is_file($root.'/quotas.db4'))
{
	$db = new dictionary($root.'/quotas.db4');
	foreach ($db as $key => $values)
	{
		printf("%s : %s\n",$key,print_r($values));
		$sql->exec(sprintf('REPLACE INTO users (user_id,quota,max_quota) VALUES ("%s",%d,%d)',$key,$values[0],200*1024**3));
	}
}

if (is_file($root.'/dynhosts.host.db4'))
{
	$db = new dictionary($root.'/dynhosts.host.db4');
	foreach ($db as $key => $values)
	{
		printf("%s : %s\n",$key,print_r($values));
		$sql->exec(sprintf('REPLACE INTO backups (backup_id,user_id,ssh_key,ssh_user) VALUES ("%s","%s","","%s")',$key,substr($key,0,strpos($key,'_')),$values[3]));
		$sql->exec(sprintf('REPLACE INTO ips (ip,backup_id) VALUES ("%s","%s")',$values[0],$key));
	}
}

change($root.'/backuppc.db',0644,'backuppc','backuppc');
