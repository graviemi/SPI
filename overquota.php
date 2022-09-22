#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\conf,
	backup\quota,
	tools\template,
	tools\str;

conf::load(require __DIR__.'/config.php');

if (($dbh = dba_open(__DIR__.'/quotas.db4','rd','db4')) === false)
		throw new Exception(sprintf('impossible d\'ouvrir la base : \'%s\'',$argv[1]));
$key = dba_firstkey($dbh);

while ($key !== false)
{
	$data = unserialize(dba_fetch($key,$dbh));
	if ($data[0] > conf::get('MAX_QUOTA'))
		printf('%s : %s'.PHP_EOL,$key,str::human_size($data[0],2,'fr'));
	$key = dba_nextkey($dbh);
}
dba_close($dbh);
