#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
$result = _bootstrap::db()->users();
while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false)
	_bootstrap::db()->update_quota($row['user_id'],backuppc::quota($row['user_id']));
