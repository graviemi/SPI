#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\quota,
	backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/config.php');

$users_list = [];
$hosts_list = backuppc::hosts_list();
foreach ($hosts_list as $data)
	$users_list[$data[3]] = 0;

foreach ($users_list as $username => $zero)
	quota::set($username);
