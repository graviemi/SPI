<?php

namespace tools;

class dictionary
{
	protected $path;
	protected $dbh;

	public function __construct($path)
	{
		$this->path = $path;
		$this->dbh = false;
	}

	public function __destruct()
	{
		$this->_close();
	}

	protected function _open()
	{
		if (($this->dbh === false) && is_file($this->path))
			$this->dbh = dba_open($this->path,'r','cdb');
	}

	protected function _close()
	{
		if ($this->dbh !== false)
			dba_close($this->dbh);
	}

	public function get($key)
	{
		$this->_open();
		if ($this->dbh !== false)
			return dba_fetch($key,$this->dbh);
		return false;
	}

	public function data()
	{
		$data = array();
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
