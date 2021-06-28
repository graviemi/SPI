<?php

namespace backup;

class conf
{
	protected static $data;

	public static function load(array $data)
	{
		self::$data = $data;
	}

	public static function get(string $key) : string
	{
		return self::$data[$key] ?? null;
	}

	public static function data()
	{
		return self::$data;
	}

	public static function hosts() : string
	{
		return self::get('BACKUPPC_CONF_PATH').'/hosts';
	}
}