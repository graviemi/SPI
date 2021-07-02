<?php

namespace backup;

use tools\dictionary;

class dynhosts
{
	public static function get_hosts_db()
	{
		return new dictionary(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','db4',true);
	}

	public static function get_ips_db()
	{
		return new dictionary(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.ip.db4','db4',true);
	}

	// retourne le dernier identifiant backuppc connu correspondant à l'adresse IP.
	public static function name(string $ip)
	{
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.ip.db4','rd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.ip.db4\'',conf::get('BACKUPPC_CONF_PATH'));
		$name = dba_fetch($ip,$dbh);
		dba_close($dbh);
		return $name;
	}

	// retourne l'ip correspondante à l'identifiant backuppc en tenant compte de la dernière IP connue de la machine
	// et de la date à laquelle elle a été enregistrée pour la dernière fois.
	public static function ip(string $name)
	{
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','rd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.host.db4\'',conf::get('BACKUPPC_CONF_PATH'));
		$line =dba_fetch($name,$dbh);
		dba_close($dbh);
		if ($line === false)
			return null;
		$data = unserialize($line);
		if (($data[2] === null) || (time() - $data[2] >= conf::get('DYNIP_VALIDITY')))
			return $data[0];
		return $data[1];
	}

	// retourne l'ip fixe
	public static function static_ip(string $name)
	{
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','rd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.host.db4\'',conf::get('BACKUPPC_CONF_PATH'));
		$line =dba_fetch($name,$dbh);
		dba_close($dbh);
		if ($line === false)
			return null;
		$data = unserialize($line);
		return $data[0];
	}

	public static function list_hosts()
	{
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','rd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.host.db4\'',conf::get('BACKUPPC_CONF_PATH'));

		$list = [];

		$key = dba_firstkey($dbh);
		while ($key !== false)
		{
			$list[$key] = unserialize(dba_fetch($key,$dbh));
			$key = dba_nextkey($dbh);
		}
		dba_close($dbh);

		return $list;		
	}

	public static function remove_host(string $name) : bool
	{
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','cd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.host.db4\'',conf::get('BACKUPPC_CONF_PATH'));
		$result = dba_delete($name,$dbh);
		dba_close($dbh);

		return $result;
	}

	// met à jour la base de résolution dynamique des adresses IPs.
	public static function update(string $name, string $ip, string $user = null)
	{
		// si l'utilisateur n'est pas propriétaire de la machine ne pas mettre à jour.
		if (($user !== null) && strncmp(strtolower($user.'_'),$name,strlen($user) + 1) !== 0)
			return ;
		$update = false; // mise à jour de la résolution inverse nécessaire
		// mise à jour résolution dynamique
		if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.host.db4','cd','db4')) === false)
			throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.host.db4\'',conf::get('BACKUPPC_CONF_PATH'));
		if (($line = dba_fetch($name,$dbh)) !== false)
		{
			$data = unserialize($line);
			if ($data[0] !== $ip)
			{
				$data[1] = $ip;
				$data[2] = time();
				dba_replace($name,serialize($data),$dbh);
				$update = true;
			}
		}
		else
		{
			dba_replace($name,serialize([$ip,null,null]),$dbh);
			$update = true;
		}
		if (rand(1,1000) === 1)
			dba_optimize($dbh);
		dba_close($dbh);

		// mise à jour résolution inverse
		if ($update)
		{
			if (($dbh = dba_open(conf::get('BACKUPPC_CONF_PATH').'/dynhosts.ip.db4','cd','db4')) === false)
				throw new exception('impossible d\'ouvrir la base d\'adress dynamique : \'%s/dynhosts.ip.db4\'',conf::get('BACKUPPC_CONF_PATH'));
			dba_replace($ip,$name,$dbh);
			if (rand(1,1000) === 1)
				dba_optimize($dbh);
			dba_close($dbh);
		}
	}
}