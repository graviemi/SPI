#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
$db = _bootstrap::new_ro_db();
$users = $db->users();
$db->close();
foreach ($users as $user)
{
	$db = _bootstrap::new_rw_db();
	$db->update_quota($user['user_id'],backuppc::quota($user['user_id']));
	$db->close();
}
