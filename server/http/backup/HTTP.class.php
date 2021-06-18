<?php

namespace backup;

use DateTime,
	DateInterval,
	DateTimeZone;

class HTTP
{
	const CACHE_NO = 0;
	const CACHE_PRIVATE = 1;
	const CACHE_PUBLIC = 2;

	private static $http_status = array(100 => 'Continue',101 => 'Switching Protocols',102 => 'Processing',200 => 'OK',
		201 => 'Created',202 => 'Accepted',203 => 'Non-Authoritative Information',204 => 'No Content',205 => 'Reset Content',
		206 => 'Partial Content',207 => 'Multi-Status',300 => 'Multiple Choices',301 => 'Moved Permanently',302 => 'Found',
		303 => 'See Other',304 => 'Not Modified',305 => 'Use Proxy',307 => 'Temporary Redirect',400 => 'Bad Request',
		401 => 'Unauthorized',402 => 'Payment Required',403 => 'Forbidden',404 => 'Not Found',405 => 'Method Not Allowed',
		406 => 'Not Acceptable',407 => 'Proxy Authentication Required',408 => 'Request Timeout',409 => 'Conflict',
		410 => 'Gone',411 => 'Length Required',412 => 'Precondition Failed',413 => 'Request Entity Too Large',
		414 => 'Request-URI Too Long',415 => 'Unsupported Media Type',416 => 'Requested Range Not Satisfiable',
		417 => 'Expectation Failed',422 => 'Unprocessable Entity',423 => 'Locked',424 => 'Failed Dependency',
		500 => 'Internal Server Error',501 => 'Not Implemented',502 => 'Bad Gateway',503 => 'Service Unavailable',
		504 => 'Gateway Timeout',505 => 'HTTP Version Not Supported',507 => 'Insufficient Storage');

	public static $header;
	public static $http_code;

	public static function status($code)
	{
		if (array_key_exists($code,self::$http_status))
			header(sprintf('HTTP/1.1 %s %s',$code,self::$http_status[$code]));
		else
			header(sprintf('HTTP/1.1 %s %s',500,self::$http_status[500]));
	}

	public static function permanentRedirect($url)
	{
		self::status(301);
		header(sprintf('Location: %s',$url));
	}

	public static function found($url)
	{
		self::status(302);
		header(sprintf('Location: %s',$url));
	}

	public static function seeOther($url)
	{
		self::status(303);
		header(sprintf('Location: %s',$url));
	}

	public static function temporaryRedirect($url)
	{
		self::status(307);
		header(sprintf('Location: %s',$url));
	}

	public static function reload()
	{
		self::found($_SERVER['REQUEST_URI']);
	}

	public static function forbidden()
	{
		self::status(403);
	}

	public static function notFound()
	{
		self::status(404);
	}

	public static function html_message(int $status, string $message, string ...$args)
	{
		self::status($status);
		if (count($args) > 0)
			$message = vsprintf($message,$args);
		header('Content-Type: text/html; charset=utf-8');
		require __DIR__.'/templates/message.php';
	}

	public static function text_message(int $status, string $message, string ...$args)
	{
		self::status($status);
		if (count($args) > 0)
			$message = vsprintf($message,$args);
		header('Content-Type: text/plain; charset=utf-8');
		echo $message;
	}

	public static function json_message(int $status, string $message, string ...$args)
	{
		self::status($status);
		if (count($args) > 0)
			$message = vsprintf($message,$args);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($message);
	}

	public static function json_send(int $status, $data)
	{
		self::status($status);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($data);
	}

	public static function send($path,$cache = 'public',$ttl = 3600)
	{
		if (! is_readable($path))
			self::status(403);
		elseif (is_file($path))
		{
			self::cacheControl($cache,$ttl);
			if (self::modifiedSince(filemtime($path)))
			{
				header(sprintf('Content-Type: %s',type::mime($path)));
				header(sprintf('Content-Length: %d',filesize($path)));
				readfile($path);
			}
		}
		else
			self::notFound();
	}

	protected static function cacheControl($cache,$ttl)
	{
		header(sprintf('Cache-Control: %s',$cache));
		if (!is_null($ttl))
		{
			$date = new DateTime('now',new DateTimeZone('GMT'));
			$date->add(new DateInterval(sprintf('PT%sS',$ttl)));
			header(sprintf('Expires: %s GMT',$date->format('D, d M Y H:i:s')));
		}
		if ($cache === 'no-cache')
			header('Pragma: no-cache');
		else
			header('Pragma:');
	}

	protected static function modifiedSince($time)
	{
		$last_modified = gmdate('D, d M Y H:i:s',$time).' GMT';
		if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])
			&& (strcasecmp($_SERVER['HTTP_IF_MODIFIED_SINCE'],$last_modified) === 0))
		{
			self::status(304);
			header('Last-modified: '.$last_modified);
			return false;
		}
		header('Last-modified: '.$last_modified);
		return true;
	}
}
