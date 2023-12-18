#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
$db = _bootstrap::new_rw_db();
$db->update_quota($argv[1],backuppc::quota($argv[1]));
$db->close();
