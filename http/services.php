<?php

ini_set('display_errors',1);
error_reporting(E_ALL);

use backup\services,
	backup\HTTP,
	backup\conf;

class _http
{
	public static $root;

	public static function load($class)
	{
		$path = sprintf('%s/%s.class.php',self::$root,strtr($class,'\\',DIRECTORY_SEPARATOR));
		if (is_file($path) && is_readable($path))
			include $path;
	}

	public static function exception($exception)
	{
		echo $exception->getMessage();
	}

	public static function register(string $root)
	{
		self::$root = $root;
		spl_autoload_register('_http::load',true,true);
		set_exception_handler('_http::exception');
		date_default_timezone_set('Europe/Paris');
		setlocale(LC_ALL,'fr_FR.UTF-8');
	}
}


_http::register(__DIR__);
conf::load(require __DIR__.'/config.php');
services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim($_SERVER['REQUEST_URI']));
