<?php

namespace backup;

class jobs
{
	protected static function _add(string $path, string $key, array $data)
	{
		if (($dbh = dba_open($path,'cd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base : \'%s\'',$path);
		if (dba_insert($key,serialize($data),$dbh) === false)
			throw new exception('impossible d\'ajouter la clé %s',$key);
		if (rand(1,1000) === 1)
			dba_optimize($dbh);
		dba_close($dbh);
	}

	protected static function _list(string $path) : array
	{
		$list = [];
		if (is_readable($path))
		{
			if (($dbh = dba_open($path,'rd','db4')) === false)
				throw new exception('impossible d\'ouvrir la base : \'%s\'',$path);
			$id = dba_firstkey($dbh);
			do {
				$list[$id] = unserialize(dba_fetch($id,$dbh));
			} while (($id = dba_nextkey($dbh)) !== false);
			dba_close($dbh);
		}
		return $list;
	}

	// 
	public static function list_new()
	{
		return self::_list(conf::get('BACKUPPC_CONF_PATH').'/jobs.new.db4');
	}

	// 
	public static function list_done()
	{
		return self::_list(conf::get('BACKUPPC_CONF_PATH').'/jobs.done.db4');
	}

	// 
	public static function done(string $id, string $data)
	{
		self::_add(conf::get('BACKUPPC_CONF_PATH').'/jobs.done.db4',$id,$data);
	}

	// 
	public static function new(string $type, string $backup_id, string $backup_num, string $share, array $paths) : string
	{
		$id = uniqid();
		self::_add(conf::get('BACKUPPC_CONF_PATH').'/jobs.new.db4',$id,[
			'type' => $type,
			'backup_id' => $backup_id,
			'backup_num' => $backup_num,
			'share' => $share,
			'paths' => $paths]);
		return $id;
	}
}