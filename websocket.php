#!/usr/bin/php
<?php

use backup\websocketd,
	backup\conf,
	backup\lang;

require __DIR__.'/bootstrap.php';

_bootstrap::init();
conf::load(require __DIR__.'/config.php');
lang::load(require __DIR__.'/languages/'._bootstrap::$lang.'.php');
websocketd::response(trim($_SERVER['REQUEST_URI']),_bootstrap::$lang);
