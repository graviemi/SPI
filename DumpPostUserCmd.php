#!/usr/bin/php
<?php

require __DIR__.'/bootstrap.php';

_bootstrap::init();

use backup\quota,
	backup\conf;

conf::load(require __DIR__.'/config.php');
quota::set($argv[1]);
