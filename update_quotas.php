#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
$users = _bootstrap::db()->users();
foreach ($users as $user)
	_bootstrap::db()->update_quota($user['user_id'],backuppc::quota($user['user_id']));
