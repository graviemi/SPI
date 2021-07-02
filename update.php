#!/usr/bin/php
<?php

use tools\template,
	backup\conf;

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
		$template = new template($source,conf::data());
		return (file_put_contents($target,$template) !== false);
	}
	return false;
}

echo 'Mise à jour sauvegarde des postes individuels...'.PHP_EOL;

(posix_getuid() === 0) || exit('Ce script doit être lancé avec des droits administrateur.'.PHP_EOL);

require __DIR__.'/bootstrap.php';

_bootstrap::init();
conf::load(require __DIR__.'/config.php');

if (template_update(__DIR__.'/installation/backup.conf.php','/etc/apache2/sites-available/backup.conf'))
{
	if (! is_link('/etc/apache2/sites-enabled/backup.conf'))
		link('../sites-available/backup.conf','/etc/apache2/sites-enabled/backup.conf');
	exec('systemctl reload apache2.service');
	exec('systemctl status apache2.service');
}

if (template_update(__DIR__.'/installation/websocketd.service.php','/etc/systemd/system/websocketd.service'))
{
	exec('systemctl daemon-reload');
	exec('systemctl websocketd restart');
	exec('systemctl status websocketd.service');
}

if (template_update(__DIR__.'/installation/config.pl.php','/etc/backuppc/config.pl'))
{
}

$files = [
	'config.php',
	'bootstrap.php',
	'check.php',
	'lookup.php',
	'clean.php',
	'list.php',
	'delete.php',
	'services.php',
	'websocket.php',
	'src',
	'http',
];

$sources = '';
foreach ($files as $name)
	$sources .= sprintf(' %s/%s',__DIR__,$name);

exec(sprintf('rsync -vrtp --delete %s %s/',$sources,conf::get('HTTP_ROOT')));
