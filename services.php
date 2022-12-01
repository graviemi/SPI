<?php

namespace backup;

require __DIR__.'/bootstrap.php';
_bootstrap::init();
lang::load(require __DIR__.'/languages/'._bootstrap::$lang.'.php');
services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim($_SERVER['REQUEST_URI']),_bootstrap::$lang);
