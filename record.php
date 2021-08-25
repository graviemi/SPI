#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\dynhosts,
	backup\conf;

conf::load(require __DIR__.'/config.php');

dynhosts::record($argv[1],$argv[2],$argv[3]);
