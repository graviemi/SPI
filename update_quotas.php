#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\quota,
	backup\backuppc,
	backup\conf;

conf::load(require __DIR__.'/config.php');

$users_list = backuppc::list_users();

foreach ($users_list as $username)
	quota::set($username);
