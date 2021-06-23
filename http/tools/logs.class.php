<?php

namespace tools;

interface logs
{
	public function message(string $message, string ...$params);
	public function success(string $message, string ...$params);
	public function primary(string $message, string ...$params);
	public function warning(string $message, string ...$params);
	public function error(string $message, string ...$params);
}
