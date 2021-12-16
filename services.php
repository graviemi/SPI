<?php

use backup\services,
	backup\conf,
	backup\lang;

require __DIR__.'/bootstrap.php';

_bootstrap::init();
conf::load(require __DIR__.'/config.php');
lang::load(require __DIR__.'/languages/'._bootstrap::$lang.'.php');
services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim($_SERVER['REQUEST_URI']),_bootstrap::$lang);
