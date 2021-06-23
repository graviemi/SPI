<?php

namespace tools\session;

class websocket implements identifier
{
	protected $id;

	public function __construct($data,$name)
	{
		$this->id = null;
		if (is_array($data) && isset($data['id']) && (strncmp($data['id'],$name,strlen($name)) === 0))
			$this->id = substr($data['id'],strlen($name));
	}

	public function isSet()
	{
		return (! is_null($this->id));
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

