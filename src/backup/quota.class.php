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
		return $db[$username] ?? 0;
	}

	// mettre à jour le quota d'un utilisateur
	public static function set(string $username)
	{
		$db = self::_db(true);
		$db[$username] = backuppc::quota($username);
	}

	// mettre à jour le quota d'un utilisateur
	public static function remove(string $username)
	{
		$db = self::_db(true);
		unset($db[$username]);
	}
}