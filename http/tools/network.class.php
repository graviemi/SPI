<?php

namespace tools;

class network
{
	protected static function _IP4($ip)
	{
		$result = array();
		foreach (explode('.',$ip) as $n)
			$result[] = (int)$n;
		return $result;
	}

	static public function ipInNetwork($ip,$net_ip,$net_mask)
	{
		$ip = inet_pton($ip);
		$net_ip = inet_pton($net_ip);
		$net_mask = inet_pton($net_mask);
		$i = 0;
		while (($i < strlen($ip)) && (($ip[$i] & $net_mask[$i]) === $net_ip[$i]))
			$i++;
		return $i === strlen($ip);
	}

	public static function isIPv4($ip)
	{
		if ((! is_string($ip)) || (preg_match('|[^0-9.]|',$ip)))
			return false;
		$parts = explode('.',$ip);
		if (count($parts) !== 4)
			return false;
		foreach ($parts as $n)
		{
			if (((int)$n < 0) || ((int)$n > 255))
				return false;
		}
		return true;
	}

	public static function IP4Network($nbit)
	{
		$network = array(0,0,0,0);
		$n = 0;
		while ($nbit >= 8)
		{
			$network[$n] = 255;
			$nbit -= 8;
			$n++;
		}
		if ($nbit > 0)
			$network[$n] = (255 << (8 - $nbit)) & 255;
		return $network;
	}

	public static function IP4test($ip,$network)
	{
		$ip = self::_IP4($ip);
		$parts = explode('/',$network);
	}
}
