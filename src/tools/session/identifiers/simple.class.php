<?php

namespace tools\session\identifiers;

use tools\session\identifier;

class simple implements identifier
{
	protected $id;

	public function __construct(string $id)
	{
		$this->id = $id;
	}

	public function isSet()
	{
		return true;
	}

	public function get()
	{
		return $this->id;
	}

	public function touch()
	{}

	public function forget()
	{}
}

