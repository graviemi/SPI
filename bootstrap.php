<?php

namespace backup;

class _bootstrap
{
	const DB_FILE = 'backuppc.db';
	const CONF_FILE = 'config.php';
	const LOG_FILE = 'error.log';

	protected static $accept = [
		'|^fr|i' => 'fr_FR',
		'|^en|i' => 'en_US'
	];
	protected static $_errors = [
		E_USER_ERROR => 'user error',
		E_USER_WARNING => 'warning',
		E_USER_NOTICE => 'notice'
	];
	protected static $configuration = [];
	protected static $db = null;
	protected static \Memcached|null $mc = null;
	public static $root;
	public static $lang;

	public static function load(string $class)
	{
		if (is_file($path = sprintf('%s/src/%s.class.php',self::$root,strtr($class,'\\',DIRECTORY_SEPARATOR))))
			require $path;
		elseif (is_file($path = sprintf('%s/src/%s.php',self::$root,strtr($class,'\\',DIRECTORY_SEPARATOR))))
			require $path;
		else
			throw new \Exception(sprintf('Unable to find class "%s"',$class),1);
	}

	public static function debug(string $message, string ...$args)
	{
		error_log(sprintf('-------------------%s%s%s',PHP_EOL,date('d/m/Y H:i:s'),PHP_EOL),3,self::get('BACKUPPC_LOG_PATH').'/debug.log');
		error_log(vsprintf($message,$args).PHP_EOL,3,self::get('BACKUPPC_LOG_PATH','/var/log/BackupPC').'/debug.log');
	}

	public static function log_error(string $message, string ...$args)
	{
		error_log(vsprintf($message,$args).PHP_EOL,3,self::get('BACKUPPC_LOG_PATH','/var/log/BackupPC').'/error.log');
	} 

	public static function log_access(string $message, string ...$args)
	{
		error_log(vsprintf($message,$args).PHP_EOL,3,self::get('BACKUPPC_LOG_PATH','/var/log/BackupPC').'/access.log');
	}

	public static function exception_handler($exception)
	{
		$message = PHP_EOL.'--------------------'.PHP_EOL;
		$message .= sprintf('date : %s'.PHP_EOL,date('Y/m/d H:i:s'));
		$message .= sprintf('EXCEPTION : "%s"',$exception->getMessage());
		$message .= sprintf('%sin file "%s" line %s',PHP_EOL,$exception->getFile(),$exception->getLine());
		foreach ($exception->getTrace() as $trace)
			$message .= sprintf('%scalled by "%s" line %s',PHP_EOL,$trace['file'] ?? 'unknown',$trace['line'] ?? 'unknown');
		$message .= PHP_EOL;
		self::log_error($message);
		header('HTTP/1.1 500 Internal Server Error');
		echo $exception->getMessage();
	}

	public static function error_handler($number, $message, $file, $line)
	{
		$message = '--------------------'.PHP_EOL;
		$message .= sprintf('date : %s'.PHP_EOL,date('Y/m/d H:i:s'));
		$message .= sprintf('%s : %s'.PHP_EOL,self::$_errors[$number] ?? 'UNKNOWN ERROR',$message);
		$message .= sprintf('%s on line %d'.PHP_EOL,$file,$line);
		self::log_error($message);
		header('HTTP/1.1 500 Internal Server Error');
		echo $message;
		return false;
	}


	public static function get(string $key, string|null $default = null) : ?string
	{
		return self::$configuration[$key] ?? $default;
	}

	public static function configuration() : array
	{
		return self::$configuration;
	}

	public static function db(int $flags = SQLITE3_OPEN_READONLY) : db
	{
		if ((self::$db === null) && isset(self::$configuration['BACKUPPC_CONF_PATH']))
			self::$db = new db(self::get('BACKUPPC_CONF_PATH').'/'.self::DB_FILE,$flags);
		return self::$db;
	}

	public static function new_ro_db()
	{
		return new db(self::get('BACKUPPC_CONF_PATH').'/'.self::DB_FILE,SQLITE3_OPEN_READONLY);
	}

	public static function new_rw_db()
	{
		return new db(self::get('BACKUPPC_CONF_PATH').'/'.self::DB_FILE,SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
	}

	public static function mc()
	{
		if (self::$mc === null)
		{
			self::$mc = new \Memcached();
			self::$mc->addServer('127.0.0.1',11211);
		}
		return self::$mc;
	}

	public static function init()
	{
		self::$root = __DIR__;
/*		ini_set('display_errors',1);
		error_reporting(E_ALL);*/
		spl_autoload_register('backup\_bootstrap::load',true,true);
		set_exception_handler('backup\_bootstrap::exception_handler');
//		set_error_handler('backup\_bootstrap::error_handler');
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
		self::$configuration = require __DIR__.'/'.self::CONF_FILE;
	}
}
