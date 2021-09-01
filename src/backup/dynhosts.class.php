<?php

namespace backup;

use tools\dictionary;

class dynhosts
{
	const HOST_DB = 'dynhosts.host.db4';
	const IP_DB = 'dynhosts.ip.db4';

	protected static function _hosts_db(bool $write = false)
	{
		return new dictionary(conf::get('BACKUPPC_CONF_PATH').'/'.self::HOST_DB,'db4',$write);
	}

	protected static function _ips_db(bool $write = false)
	{
		return new dictionary(conf::get('BACKUPPC_CONF_PATH').'/'.self::IP_DB,'db4',$write);
	}

	// retourne le dernier identifiant backuppc connu correspondant à l'adresse IP.
	public static function name(string $ip)
	{
		$ips = self::_ips_db();
		return $ips[$ip];
	}

	public static function hosts_list()
	{
		return self::_hosts_db();
	}
	// retourne l'ip correspondante à l'identifiant backuppc en tenant compte de la dernière IP connue de la machine
	// et de la date à laquelle elle a été enregistrée pour la dernière fois.
	public static function ip(string $name)
	{
		$hosts = self::_hosts_db();
		if (($data = $hosts[$name]) === null)
			return null;
		if (($data[2] === null) || (time() - $data[2] >= conf::get('DYNIP_VALIDITY')))
			return $data[0];
		return $data[1];
	}

	// retourne l'ip fixe
	public static function static_ip(string $name)
	{
		$hosts = self::_hosts_db();
		if (($data = $hosts[$name]) === null)
			return null;
		return $data[0];
	}

	// retourne le nom du compte ssh
	public static function user(string $name)
	{
		$hosts = self::_hosts_db();
		if (($data = $hosts[$name]) === null)
			return null;
		return $data[3];
	}

	public static function clean(array $used)
	{
		$hosts = self::_hosts_db(true);
		$useless = [];
		foreach ($hosts as $backup_id => $data)
		{
			if (! isset($used[$backup_id]))
				$useless[$backup_id] = $data;
		}

		print_r($useless);

		$ips = self::_ips_db(true);
		foreach ($useless as $name => $data)
		{
			printf("suppression entrées %s, %s, %s\n",$name,$data[0],$data[1]);
			$hosts->remove($name);
			if ($data[0] !== null) $ips->remove($data[0]);
			if ($data[1] !== null) $ips->remove($data[1]);
		}
	}

	// enregistrement d'un nouveau nom et ip
	public static function record(string $hostname, string $hostip, string $username)
	{
		$hosts = self::_hosts_db(true);
		$hosts[$hostname] = [$hostip,null,null,$username];
		$ips = self::_ips_db(true);
		$ips[$hostip] = $hostname;
	}

	// met à jour de l'ip.
	public static function update(string $hostname, string $hostip)
	{
		$update = false; // mise à jour de la résolution inverse nécessaire
		$hosts = self::_hosts_db(true);
		if (($data = $hosts[$hostname]) !== null)
		{
			if ($data[0] !== $hostip)
			{
				$data[1] = $hostip;
				$data[2] = time();
				$hosts[$hostname] = $data;
				$update = true;
			}
		}

		// mise à jour résolution inverse
		if ($update)
		{
			$ips = self::_ips_db(true);
			$ips[$hostip] = $hostname;
		}
	}

	public static function remove(string $backup_id)
	{
		$hosts = self::_hosts_db(true);
		$ips = self::_ips_db(true);
		$data = $hosts[$backup_id];
		unset($hosts[$backup_id]);
		if ($data[0] !== null) unset($ips[$data[0]]);
		if ($data[1] !== null) unset($ips[$data[1]]);
	}
}