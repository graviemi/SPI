<?php

namespace tools;
// imcomplet !

class fs
{
	protected static function _recurse($path,$callable,$parameters)
	{
		if (strpos($path,'*') !== false)
		{
			$dirpath = dirname($path);
			$pattern = basename($path);
			$list = scandir($dirpath);
			foreach ($list as $name)
			{
				if (($name === '.') || ($name === '..'));
				elseif (fnmatch($pattern,$name))
					self::_recurse($dirpath.'/'.$name,$callable,$parameters);
			}
		}
		elseif (is_dir($path))
		{
			$list = scandir($path);
			foreach ($list as $name)
			{
				if (($name === '.') || ($name === '..'));
				else
					self::_recurse($path.'/'.$name,$callable,$parameters);
			}
			call_user_func(array('self',$callable),$path,$parameters);
		}
		else
			call_user_func(array('self',$callable),$path,$parameters);
	}

	public static function recurse($path,$callable,$parameters = null)
	{
		if (is_dir($path))
		{
			$list = scandir($path);
			foreach ($list as $name)
			{
				if (($name === '.') || ($name === '..'));
				else
					self::recurse($path.'/'.$name,$callable,$parameters);
			}
			return call_user_func($callable,$path,$parameters);
		}
		return call_user_func($callable,$path,$parameters);
	}

	public static function canonicalize($path)
	{
		$result = array();
		$parts = explode('/',trim($path,'/'));
		foreach ($parts as $name)
		{
			if ($name === '.' || $name === '');
			elseif ($name === '..')
			{
				if (count($result) > 0)
					array_pop($result);
			}
			else
				array_push($result,$name);
		}
		if ($path[0] === '/')
			return '/'.implode('/',$result);
		return implode('/',$result);
	}

	public static function tts($path)
	{
		return rtrim($path,'/');
	}

	public static function extension($path)
	{
		if (($pos = strrpos($path,'.')) !== false)
			return strtolower(substr($path,$pos + 1));
		else
			return '';
	}

	public static function unlink($path)
	{
		return is_file($path) && is_writable($path) && unlink($path);
	}

	public static function remove($path)
	{
		return file_exists($path) && self::recurse($path, function(string $path) : bool {
			return (is_dir($path) && rmdir($path)) || unlink($path);
		});
	}

	public static function catalog($path)
	{
		$catalog = array('files' => array(), 'dirs' => array());
		if (is_dir($path) && (($dir = opendir($path)) !== false))
		{
			while (($name = readdir($dir)) !== false)
			{
				if (($name === '.') || ($name === '..'));
				elseif (is_dir($path.'/'.$name))
					$catalog['dirs'][] = $name;
				else
					$catalog['files'][] = $name;
			}
			closedir($dir);
		}
		else
			throw new Exception(sprintf('path \'%s\' does not exists or is not a directory',$path));
		return $catalog;
	}

	public static function chown($path,$user,$group)
	{
		return file_exists($path) && self::recurse($path, function(string $path) use ($user, $group) : bool {
			return chown($path,$user) && chgrp($path,$group);
		});
	}

	public static function chmod($path,$mode)
	{
		return file_exists($path) && self::recurse($path, function(string $path) use ($mode) : bool {
			return chmod($path,$mode);
		});
	}
}
