<?php

namespace tools;

class str
{
	const ADDRESS_SYNTAX = '|^(?=[A-Z0-9][A-Z0-9@._%+-]{5,253}+$)[A-Z0-9._%+-]{1,64}+@((?:(?=[A-Z0-9-]{1,63}+\.)[A-Z0-9]++(?:-[A-Z0-9]++)*+\.){1,8}+[A-Z]{2,63}+)$|i';
	const IPV4_SYNTAX = '/^([1-2][0-9]{0,2}|[3-9][0-9]?)(\.(0|[1-2][0-9]{0,2}|[3-9][0-9]?)){3,3}$/';
	const DOMAIN_NAME_SYNTAX = '|^[a-z0-9_-]++(\.[a-z0-9_-]++)++$|';

	protected static $units = [
		'fr' => [['Go',1073741824],['Mo',1048576],['Ko',1024],['octets',1],['',1]],
		'en' => [['Gb',1073741824],['Mb',1048576],['Kb',1024],['bytes',1],['',1]]
	];


	public static function isValidEmail($address)
	{
		return preg_match(self::ADDRESS_SYNTAX,trim(strtolower($address)));
	}

	public static function is_IPv4($str)
	{
		return preg_match(self::IPV4_SYNTAX,$str);
	}

	public static function check_domain($name)
	{
		$name = strtolower(trim($name));
		if (!preg_match('|^[a-z0-9_-]++(\.[a-z0-9_-]++)++$|',$name))
			throw new exception(sprintf('domain name \'%s\' syntax error',$name));
		return $name;
	}

	public static function is_domain_name($name)
	{
		return preg_match(self::DOMAIN_NAME_SYNTAX,$name);
	}

	public static function is_domain_selector($name)
	{
		$name = strtolower($name);
		if (!preg_match('|^(\*\.)?+[a-z0-9-]++(\.[a-z0-9-]++)++$|',$name))
			throw new exception(sprintf('domain selector \'%s\' syntax error',$name));
		return $name;
	}

	public static function is_integer($string)
	{
		if (!preg_match('|^[1-9][0-9]*$|',$string))
			throw new exception(sprintf('number \'%s\' syntax error',$string));
		return $string;
	}

	public static function mail_domain($name)
	{
		if (! is_string($name))
			return null;
		$parts = explode('@',trim($name));
		if (count($parts) === 2)
			return $parts[1];
		return null;
	}

	public static function main_domain($name)
	{
		if (! is_string($name))
			return null;
		$parts = explode('.',trim($name));
		if (($count = count($parts)) < 2)
			return null;
		return $parts[$count - 2].'.'.$parts[$count - 1];
	}

	public static function human_size(int $bytes,int $decimal = 2,$lang = 'fr') : string
	{
		$pow = pow(10,$decimal);
		foreach (self::$units[$lang] as $unit)
			if ($bytes > $unit[1]) break;
		if ($decimal > 0)
			return sprintf('%d.%d %s',round($bytes / $unit[1]),round($bytes * $pow / $unit[1]) % $pow,$unit[0]);
		return sprintf('%d %s',round($bytes / $unit[1]),$unit[0]);
	}
}
