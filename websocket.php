#!/usr/bin/php
<?php

use backup\websocketd,
	backup\conf;

require __DIR__.'/bootstrap.php';

_bootstrap::init();
conf::load(require __DIR__.'/config.php');
websocketd::response(trim($_SERVER['REQUEST_URI']));
