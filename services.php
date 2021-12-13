<?php

use backup\services,
	backup\conf;

require __DIR__.'/bootstrap.php';

_bootstrap::init();
conf::load(require __DIR__.'/config.php');
services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim($_SERVER['REQUEST_URI']),_bootstrap::$lang);
