#!/usr/bin/php
<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
lang::load(require __DIR__.'/languages/'._bootstrap::$lang.'.php');
websocketd::response(trim($_SERVER['REQUEST_URI']),_bootstrap::$lang);
