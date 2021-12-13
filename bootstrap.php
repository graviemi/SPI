<?php

class _bootstrap
{
	protected static $accept = [
		'|^fr-?|' => 'fr_FR',
		'|^en-?|' => 'en_US'
	];
	public static $root;
	public static $lang;

	public static function load(string $class)
	{
		require sprintf('%s/src/%s.class.php',self::$root,strtr($class,'\\',DIRECTORY_SEPARATOR));
	}

	public static function exception($exception)
	{
		$message = $exception->getMessage();
		$message .= sprintf(', %s (%s)',$exception->getFile(),$exception->getLine());
		foreach ($exception->getTrace() as $trace)
			$message .= sprintf(', %s (%s)',$trace['file'],$trace['line']);
		error_log($message);
	}

	public static function init()
	{
		self::$root = __DIR__;
		ini_set('display_errors',1);
		error_reporting(E_ALL);
		spl_autoload_register('_bootstrap::load',true,true);
		set_exception_handler('_bootstrap::exception');
		date_default_timezone_set('Europe/Paris');
		self::$lang = 'en_US';
		if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE']))
		{
			$prefs = explode(',',$_SERVER['HTTP_ACCEPT_LANGUAGE']);
			foreach ($prefs as $lang)
			{
				foreach (self::$accept as $regex => $value)
				{
					if (preg_match($regex,$lang))
					{
						self::$lang = $value;
						break 2;
					}
				}
			}
		}
		setlocale(LC_ALL,self::$lang.'.UTF-8');
	}
}
