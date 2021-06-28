<?php

namespace tools;

interface uis extends logs
{
	public function accept(string $message,string ...$params): bool;
	public function choose(array $choices, string $message, string ...$parameters) : string;
	public function input(string $message, string $default = null, string ...$params);
}
