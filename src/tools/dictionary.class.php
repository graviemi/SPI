<?php

namespace tools;

class dictionary
{
	protected $path;
	protected $dbh;
	protected $type;
	protected $write;

	public function __construct(string $path, string $type = 'db4', bool $write = false)
	{
		$this->path = $path;
		$this->dbh = false;
		$this->type = 'db4';
		$this->write = $write;
	}

	public function __destruct()
	{
		$this->_close();
	}

	protected function _open()
	{
		if (($this->dbh === false) && is_file($this->path))
		{
			if ($this->write)
				$this->dbh = dba_open($this->path,'cd',$this->type);
			else
				$this->dbh = dba_open($this->path,'rd',$this->type);
		}
	}

	protected function _close()
	{
		if ($this->dbh !== false)
			dba_close($this->dbh);
	}

	public function get(string $key)
	{
		$this->_open();
		if ($this->dbh !== false)
			return dba_fetch($key,$this->dbh);
		return false;
	}

	public function set(string $key, string $value)
	{
		if (! $this->write)
			return false;
		$this->_open();
		if ($this->dbh !== false)
			return dba_replace($key,$value,$this->dbh);
		return false;
	}

	public function remove(string $key)
	{
		if (! $this->write)
			return false;
		$this->_open();
		if ($this->dbh !== false)
			return dba_delete($key,$this->dbh);
		return false;
	}

	public function get_data(string $key)
	{
		return unserialize($this->get($key));
	}

	public function set_data(string $key, string $value)
	{
		return $this->set($key,serialize($value));
	}

	public function list()
	{
		$data = [];
		$this->_open();
		if ($this->dbh !== false)
		{
			$key = dba_firstkey($this->dbh);
			while ($key !== false)
			{
				$data[$key] = $this->get($key);
				$key = dba_nextkey($this->dbh);
			}
		}
		return $data;
	}
}
