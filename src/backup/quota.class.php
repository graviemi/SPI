<?php

namespace backup;

use tools\dictionary;

class quota
{
	const QUOTA_DB = 'quotas.db4';

	protected static function _db(bool $write = false)
	{
		return new dictionary(conf::get('BACKUPPC_CONF_PATH').'/'.self::QUOTA_DB,'db4',$write);
	}

	// retourne le quota associé à un compte utilisateur.
	public static function get(string $username)
	{
		$db = self::_db();
		$data = $db[$username] ?? [0,null];
		if (is_array($data))
			return $data;
		return [$data,null];
	}

	public static function set_last(string $username,int $timestamp = null)
	{
		$db = self::_db(true);
		$data = $db[$username];
		if (is_array($data))
			$data[1] = $timestamp ?? time();
		else
			$data = [$data,$timestamp ?? time()];
		$db[$username] = $data;
	}

	// mettre à jour le quota d'un utilisateur
	public static function set(string $username)
	{
		$db = self::_db(true);
		$db[$username] = [backuppc::quota($username),null];
	}

	// mettre à jour le quota d'un utilisateur
	public static function remove(string $username)
	{
		$db = self::_db(true);
		unset($db[$username]);
	}

	public static function to_array()
	{
		$data = [];
		$db = self::_db();
		foreach ($db as $key => $datum)
			$data[$key] = $datum;
		return $data;
	}
}