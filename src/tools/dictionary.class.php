<?php

namespace tools;

use iterator,
	arrayaccess;

class dictionary implements iterator,arrayaccess
{
	protected $path;
	protected $dbh;
	protected $type;
	protected $write;
	protected $key = null;

	public function __construct(string $path, string $type = 'db4', bool $write = false)
	{
		$this->path = $path;
		$this->dbh = false;
		$this->type = 'db4';
		$this->write = $write;
		if (! is_file($this->path))
			dba_close(dba_open($path,'nd',$type));
	}

	public function __destruct()
	{
		$this->_close();
	}

	protected function _open()
	{
		if ($this->dbh === false)
		{
			if ($this->write)
				$this->dbh = dba_open($this->path,'cd',$this->type);
			elseif (is_readable($this->path))
				$this->dbh = dba_open($this->path,'rd',$this->type);
			if ($this->dbh === false)
				throw new exception('problème à l\'ouverture de "%s"',$this->path);
		}
		return $this->dbh !== false;
	}

	protected function _close()
	{
		if ($this->dbh !== false)
		{
			dba_sync($this->dbh);
			if (rand(1,1000) === 1)
				@dba_optimize($this->dbh);
			dba_close($this->dbh);
		}
	}

	public function exists(string $key)
	{
		return $this->_open() && dba_exists($key,$this->dbh);
	}

	public function get(string $key)
	{
		if ($this->_open())
		{
			$data = dba_fetch($key,$this->dbh);
			if ($data === false)
				return null;
			return unserialize($data);
		}
		return null;
	}

	public function set(string $key, $value)
	{
		if ($this->write && $this->_open())
			return dba_replace($key,serialize($value),$this->dbh);
		return false;
	}

	public function remove(string $key)
	{
		if ($this->write && $this->_open())
			return dba_delete($key,$this->dbh);
		return false;
	}

	public function offsetExists($key)
	{
		return $this->exists($key);
	}

	public function offsetGet($key)
	{
		return $this->get($key);
	}

	public function offsetSet($key,$value)
	{
		$this->set($key,$value);
	}

	public function offsetUnset($key)
	{
		$this->remove($key);
	}

	public function current()
	{
		if ($this->valid())
			return $this->get($this->key);
		return null;
	}

	public function key()
	{
		return $this->key;
	}

	public function next()
	{
		if ($this->valid())
			$this->key = dba_nextkey($this->dbh);
	}

	public function rewind()
	{
		if ($this->_open())
			$this->key = dba_firstkey($this->dbh);
	}

	public function valid()
	{
		return ($this->key !== false) && ($this->key !== null);
	}
}
