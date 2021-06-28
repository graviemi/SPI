<?php

namespace tools;
// imcomplet !

class fs
{
	public function __construct()
	{
	}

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
			call_user_func($callable,$path,$parameters);
		}
		else
			call_user_func($callable,$path,$parameters);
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

	public static function rm($path)
	{
		if (is_link($path))
			unlink($path);
		elseif (is_dir($path))
		{
			$list = scandir($path);
			foreach ($list as $name)
			{
				if (($name === '.') || ($name === '..'));
				else
					self::rm($path.'/'.$name);
			}
			rmdir($path);
		}
		else
			unlink($path);
	}

	public static function stat_set($path,$stat)
	{
		chmod($path,$stat['mode']);
		chown($path,$stat['uid']);
		chgrp($path,$stat['gid']);
		touch($path,$stat['mtime']);
	}

	protected function _remove($path)
	{
		if (is_dir($path))
			rmdir($path);
		else
			unlink($path);
	}

	public function remove($path)
	{
		if (!file_exists($path))
			return;
		self::recurse($path,array('self','_remove'));
	}

	public static function last_access($path)
	{
		$time = 0;

		if (($dir = opendir($path)) !== false)
		{
			while (($name = readdir($dir)) !== false)
			{
				if (($name === '.') || ($name === '..') || ($name === '.nosave'));
				elseif (is_dir($path.'/'.$name))
					$time = max($time,self::last_access($path.'/'.$name));
				else
					$time = max($time,filemtime(realpath($path.'/'.$name)));
			}
			closedir($dir);
		}

		return $time;
	}

	public function realpath($path)
	{
	}

	public function catalog($path)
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

	public function get_file($path)
	{
		return $path;
	}

	public function fopen($path,$mode = 'r')
	{
		return fopen($path,$mode);
	}

	public function file_put($local_path,$path,$replace = false)
	{
	}

	public function exists($path)
	{
		return file_exists($path);
	}

	public function stat($path)
	{
		return stat($path);
	}

	public function mtime($path)
	{
		return filemtime($path);
	}

	public function is_dir($path)
	{
		return is_dir($path);
	}

	public function is_file($path)
	{
		return is_file($path);
	}

	public function is_link($path)
	{
		return is_link($path);
	}

	public function touch($path)
	{
		return touch($path);
	}

	protected static function _chown($path,$parameters)
	{
		chown($path,$parameters[0]);
		chgrp($path,$parameters[1]);
	}

	public static function chown($path,$user,$group)
	{
		self::_recurse($path,'_chown',array($user,$group));
	}

	public function chmod($path,$mode)
	{
		return chmod($path,$mode);
	}

	public function exec($command)
	{
		return exec($command);
	}

	public static function dir_make($path,$mode = 0755)
	{
		return @mkdir($path,$mode,true);
	}

	public function file($path)
	{
		return file($path,FILE_IGNORE_NEW_LINES);
	}

	public static function link_remove($path,$dir_path)
	{
		$path = realpath($path);
		$dir_path = self::tts($dir_path);
		if (($catalog = scandir($dir_path)) === false)
			throw new Exception('scandir');
		foreach ($catalog as $name)
		{
			$file_path = $dir_path.'/'.$name;
			if (is_link($file_path))
			{
				$target = realpath(readlink($file_path));
				if ($target === $path)
					unlink($file_path);
			}
		}
	}
}
