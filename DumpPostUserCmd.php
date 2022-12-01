#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
_bootstrap::db()->update_quota($argv[1],backuppc::quota($argv[1]));
