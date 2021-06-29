<?php

class _bootstrap
{
	public static $root;

	public static function load(string $class)
	{
		$path = sprintf('%s/src/%s.class.php',self::$root,strtr($class,'\\',DIRECTORY_SEPARATOR));
		if (is_file($path) && is_readable($path))
			include $path;
	}

	public static function exception($exception)
	{
		echo $exception->getMessage().PHP_EOL;
	}

	public static function init()
	{
		self::$root = __DIR__;
		ini_set('display_errors',1);
		error_reporting(E_ALL);
		spl_autoload_register('_bootstrap::load',true,true);
		set_exception_handler('_bootstrap::exception');
		date_default_timezone_set('Europe/Paris');
		setlocale(LC_ALL,'fr_FR.UTF-8');
	}
}
