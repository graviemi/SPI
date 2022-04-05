<?php

namespace backup;

class network
{
	public static function get_ip()
	{
		return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
	}

	public static function check_ping(string $ip) : bool
	{
		return @exec(sprintf('ping -c 1 -n -W 1 %s',$ip),$output,$code) && ($code === 0);
	}

	public static function check_tcp(string $ip, string $port) : bool
	{
		return @fclose(fsockopen($ip, $port, $error_code, $error_message, 1));
	}

	public static function check_ssh_rsync(string $ip, string $user, &$rsync_version, array $extra_args = []) : int
	{
		$extra = '';
		foreach ($extra_args as $values)
			$extra .= sprintf(' %s %s',$values[0],$values[1]);
		$output = [];
		if (@exec(sprintf('ssh -o StrictHostKeyChecking=no -o ConnectTimeout=1%s %s@%s "rsync --version"',$extra,$user,$ip),$output,$code) !== false)
		{
			if (($code !== 255)
				&& (count($output) > 0)
				&& preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$output[0],$matches))
				$rsync_version = $matches[1];
		}
		return $code;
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