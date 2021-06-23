<?php

namespace tools\data;

use iterator,
	arrayAccess,
	countable;

class arrayColumn implements iterator,arrayAccess,countable
{
	protected $data;
	protected $name;

	public function __construct(arrayAccess $data, string $name)
	{
		$this->data = $data;
		$this->name = $name;
	}

	public function offsetExists($key)
	{
		return $this->data->offsetExists($key);
	}

	public function offsetGet($key)
	{
		return $this->data->offsetGet($key)[$this->name] ?? null;
	}

	public function offsetSet($key,$value)
	{}

	public function offsetUnset($key)
	{}

	public function count()
	{
		return $this->data->count();
	}

	public function current()
	{
		return $this->data->current()[$this->name];
	}

	public function key()
	{
		return $this->data->key();
	}

	public function next()
	{
		$this->data->next();
	}

	public function rewind()
	{
		$this->data->rewind();
	}

	public function valid()
	{
		return $this->data->valid();
	}
}
