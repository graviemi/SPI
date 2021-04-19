<?php

$config = require 'config.php';

foreach ($config as $name => $value)
	printf('%s="%s"%s',$name,$value,PHP_EOL);