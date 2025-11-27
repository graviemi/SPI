<?php

namespace backup;

use tools\shell;

class network
{
	public static $error_code;
	public static $error_message;
	public static $return_code;

	public static $key_hash = [
		'ssh-ed25519' => 0,
		'ecdsa-sha2-nistp256' => 1,
		'ssh-rsa' => 2
	];

	public static $ips;
	public static $backup;

	public static function get_ip()
	{
		return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
	}

	public static function check_ping(string $ip) : bool
	{
		return @exec(sprintf('ping -c 1 -n -W 1 %s 2> /dev/null',$ip),$output,self::$error_code) && (self::$error_code === 0);
	}

	public static function check_tcp(string $ip, string $port) : bool
	{
		return (($h = @fsockopen($ip, $port, self::$error_code, self::$error_message, 1)) !== false)
			&& @fclose($h);
	}

	public static function check_ssh_rsync(string $ip, string $user, &$rsync_version, string $rsync_path = 'rsync', array $extra_args = []) : int
	{
		$extra = '';
		foreach ($extra_args as $values)
			$extra .= sprintf(' %s %s',$values[0],$values[1]);
		$output = [];
		$rsync_version = null;
		if (@exec(sprintf('ssh -o StrictHostKeyChecking=accept-new -o ConnectTimeout=10%s %s@%s "%s --version"',$extra,$user,$ip,$rsync_path),$output,self::$error_code) !== false)
		{
			if ((self::$error_code !== 255)
				&& (count($output) > 0)
				&& preg_match('|^rsync\h+version\h+([\d.]+)|',$output[0],$matches))
				$rsync_version = $matches[1];
		}
		return self::$error_code;
	}

	// *** ne sert à rien pour l'instant ***
/*	public static function update_ssh_key(string $backup_id, string $ip, string $key) : bool
	{
		$configuration = new configuration($backup_id);
		$db = _bootstrap::new_ro_db();
		$ips = $db->backup_ips($backup_id);
		$backup = $db->backup($backup_id);
		$db->close();
		$keys_count = 0;
		foreach ($ips as $ip => $data)
		{
			if (($ssh_key = self::ssh_key($ip)) === null)
				continue;
			$from_ip = $ip;
			$keys_count++;
		}
		if (keys_count === 1)
		{
			$output = [];
			$db = _bootstrap::new_rw_db();
			$db->update_ssh_key($backup_id,$ssh_key);
			$db->close();
			@exec(sprintf('ssh-keygen -f "%s/.ssh/known_hosts" -R "%s"',_bootstrap::get('BACKUPPC_CONF_PATH'),$from_ip),$output,self::$error_code);
			if (self::$error_code !== 0)
			{
				
			}
			return true;
		}
		return false;
	}*/

	public static function resolv(string $backup_id, bool $use_current = false, bool $register_use = false) : ?string
	{
		$db = _bootstrap::new_ro_db();
		self::$ips = $db->backup_ips($backup_id);
		self::$backup = $db->backup($backup_id);
		$db->close();
		if ($use_current && (($ssh_key = self::ssh_key($current = self::get_ip())) !== null))
		{
			if (isset(self::$ips[$current]) && (self::$ips[$current]['type'] === 0) && (self::$backup['ssh_key'] === $backup_id))
			{
				$db = _bootstrap::new_rw_db();
				$db->update_ssh_key($backup_id,$ssh_key);
				$db->close();
				return $current;
			}
			if (self::$backup['ssh_key'] === $ssh_key)
			{
				if ($register_use)
				{
					$db = _bootstrap::new_rw_db();
					$db->increment_ip_use($ip);
					$db->close();
				}
				return $current;
			}
		}
		foreach (self::$ips as $ip => $data)
		{
			if (($ssh_key = self::ssh_key($ip)) === null)
				continue;
			if (self::$backup['ssh_key'] === $backup_id)
			{
				$db = _bootstrap::new_rw_db();
				$db->update_ssh_key($backup_id,$ssh_key);
				$db->close();
				return $ip;
			}
			if ($ssh_key === self::$backup['ssh_key'])
			{
				if ($register_use)
				{
					$db = _bootstrap::new_rw_db();
					$db->increment_ip_use($ip);
					$db->close();
				}
				return $ip;
			}
		}
		foreach (self::$ips as $ip => $data)
			return $ip;
		return null;
	}

	public static function resolvBPC(string $backup_id) : ?string
	{
		$conf = new configuration($backup_id);
		if ((($ip = _bootstrap::mc()->get('IP_'.$backup_id)) !== false) && (self::ssh_key($ip) === $conf['ssh_key']))
			return $ip;
		foreach ($conf['ips'] as $ip)
		{
			if (self::ssh_key($ip) === $conf['ssh_key'])
				return $ip;
		}
		return null;
	}

	public static function resolv2(configuration $conf, bool $use_current = false, bool $register_use = false) : ?string
	{
		if ($use_current)
		{
			$current_ip = self::get_ip();
			if (self::ssh_key($current_ip) === $conf['ssh_key'])
				return $current_ip;
		}
		foreach ($conf['ips'] as $ip)
		{
			if (self::ssh_key($ip) === $conf['ssh_key'])
				return $ip;
		}
/*		if (count($conf['ips']) > 0)
			return $conf['ips'][0];*/
		return null;
	}

	public static function ssh_key(string $ip) : string|null
	{
		$prefered = null;
		$level = 255;
		$output = [];
		if (exec(sprintf('/usr/bin/ssh-keyscan -T 10 %s 2>> /dev/null',$ip),$output,self::$return_code) === false)
			return null;
		foreach ($output as $line)
		{
			if (preg_match('|^[^ ]+ +([0-9a-z-]+) +([^ ]+)|',$line,$matches))
			{
				if ((self::$key_hash[$matches[1]] ?? 254) < $level)
				{
					$level = self::$key_hash[$matches[1]] ?? 254;
					$prefered = $matches[1].$matches[2];
				}
			}
		}

		return $prefered;
	}

	public static function ssh_catalog(string $ip, string $user) : array
	{
		$output = [];
		if (@exec(sprintf('ssh -o StrictHostKeyChecking=no -o ConnectTimeout=1 %s@%s "rsync --version"',$user,$ip),$output,$code) !== false)
		{
			if (($code !== 255)
				&& (count($output) > 0)
				&& preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$output[0],$matches))
				$rsync_version = $matches[1];
		}
		return $code;
	}
}