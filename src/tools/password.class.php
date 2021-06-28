<?php

namespace tools;

class password
{
	const MIN_PASSWORD_LENGTH = 8;
	const MIN_PASSWORD_GROUPS = 4;
	const MIN_PASSWORD_CHARS = 6;

	static private $chars_groups = [
		0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,
		0,4,4,4,4,4,4,4,4,4,4,4,4,4,4,4,3,3,3,3,3,3,3,3,3,3,4,4,4,4,4,4,
		4,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,4,0,4,4,4,
		0,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,2,4,4,4,0,0,
		0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,
		0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,
		0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,
		0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0
	];
	static private $salt_chars = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
	static public $errors;

	static public function salt($length = 8)
	{
		$last = strlen(self::$salt_chars) - 1;
		$salt = '';
		for ($i = 0; $i < $length ; $i++)
			$salt .= self::$salt_chars[rand(0,$last)];
		return $salt;
	}

	static public function password($length = self::MIN_PASSWORD_LENGTH)
	{
		$counts = [null,[2,4],[2,4],[2,3],[1,1]];
		$groups = [[],[],[],[],[]];
		foreach (self::$chars_groups as $code => $group)
			$groups[$group][] = chr($code);
		$order = [1,2,3,4];
		for ($n = 3; $n > 0; $n--)
		{
			$p = rand(0,$n);
			if ($p !== $n)
			{
				$t = $order[$n];
				$order[$n] = $order[$p];
				$order[$p] = $t;
			}
		}
		if ($length < self::MIN_PASSWORD_LENGTH)
			$length = self::MIN_PASSWORD_LENGTH;
		do
		{
			$password = '';
			foreach ($order as $group)
			{
				$count = rand($counts[$group][0],$counts[$group][1]);
				for ($i = 0; $i < $count; $i++)
					$password .= $groups[$group][rand(0,count($groups[$group]) - 1)];
			}
		}
		while (!self::isStrong($password));
		return $password;
	}

	static public function isStrong($password)
	{
		$infos = self::complexity($password);
		self::$errors = [];
		if ($infos['size'] < self::MIN_PASSWORD_LENGTH)
			self::$errors[] = 'trop court';
		if (array_sum($infos['groups-count']) < self::MIN_PASSWORD_GROUPS)
			self::$errors[] = 'trop simple';
		if (array_sum($infos['groups-chars']) < self::MIN_PASSWORD_CHARS)
			self::$errors[] = 'trop uniforme';
		if ($infos['groups-count'][0] > 0)
			self::$errors[] = 'caractère invalide';
		return count(self::$errors) === 0;
	}

	static public function md5($password,$salt)
	{
		return crypt($password,'$1$'.$salt.'$');
	}

	static public function sha512($password,$salt)
	{
		return crypt($password,'$6$'.$salt.'$');
	}

	static public function sha512Compare($password,$hash)
	{
		if (strncmp($hash,'{SHA512-CRYPT}',14) === 0)
			$hash = substr($hash,14);
		$salt = substr($hash,3,strpos($hash,'$',3) - 3);
		return ($hash === crypt($password,'$6$'.$salt.'$'));
	}

	public static function complexity($password)
	{
		$infos = array(
			'size' => strlen($password),
			'groups-count' => array_fill(0,5,0),
			'groups-chars' => array_fill(0,5,0));
		$chars = array_fill(0,256,false);
		$group = -1;
		for ($i = 0; $i < strlen($password); $i++)
		{
			$ascii = ord($password[$i]);
			if ($group !== ($ng = self::$chars_groups[$ascii]))
				$infos['groups-count'][$ng]++;
			$group = $ng;
			if (!$chars[$ascii])
				$infos['groups-chars'][$group]++;
			$chars[$ascii] = true;
		}
		return $infos;
	}
}
