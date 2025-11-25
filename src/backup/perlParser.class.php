<?php

namespace backup;

class perlParser
{
	protected static $rules = [
		['|\G(\s+)|','ignore'],
		['|\G(#[^\n]*)\n|','ignore'],
		['|\G,|','comma'],
		['|\G=>|','arrow'],
		['|\G[({]|','o_brace'],
		['|\G[})]|','c_brace'],
		['|\G\[|','o_bracket'],
		['|\G\]|','c_bracket'],
		['|\G(\d+)|','int'],
		['|\G"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|','str'],
		['|\G\'([^\'\\\\]*(?:\\\\.[^\'\\\\]*)*)\'|','str'],
		['|\Gundef|i','null'],
		['|\G([^\]},]+)|','other']
	];

	protected string $code;
	protected int $position;
	protected int $length;
	protected string|null $token;
	protected string|null $type;

	protected function _sample()
	{
		return substr($this->code,$this->position - 10,9)
			.'>'.substr($this->code,$this->position,1)
			.'<'.substr($this->code,$this->position + 1, 9);
	}

	protected function _read_next()
	{
		if ($this->position >= $this->length)
			return;
		do
		{
			$this->token = null;
			$this->type = null;
			foreach (self::$rules as $rule)
			{
				if (preg_match($rule[0],$this->code,$matches,0,$this->position))
				{
					$this->position += strlen($matches[0]);
					$this->token = $matches[1] ?? '';
					$this->type = $rule[1];
					break;
				}
			}
			if ($this->type === null)
				throw new exception('Unreconize token on character %d : %s',$this->position,$this->_sample());
		}
		while ($this->type === 'ignore');
	}

	protected function _read_array()
	{
		$data = [];
		$this->_read_next();
		while (($this->position < $this->length) && ($this->type !== 'c_bracket'))
		{
			$data[] = $this->_read_value();
			if ($this->type === 'comma')
				$this->_read_next();
			else
				break;
		}
		if ($this->type !== 'c_bracket')
			throw new exception('read_array : unexpected type "%s" token "%s" expecting closing braket',$this->type,$this->token);
		$this->_read_next();
		return $data;
	}

	protected function _read_object()
	{
		$data = [];
		$this->_read_next();
		while (($this->position < $this->length) && ($this->type !== 'c_brace'))
		{
			if ($this->type !== 'str')
				throw new exception('read_object : unexpected type "%s" token "%s" expecting string',$this->type,$this->token);
			$key = backuppc::perl2utf8($this->token);
			$this->_read_next();
			if ($this->type !== 'arrow')
				throw new exception('read_object : unexpected type "%s" token "%s" expecting arrow',$this->type,$this->token);
			$this->_read_next();
			$data[$key] = $this->_read_value();
			if ($this->type === 'comma')
				$this->_read_next();
			else
				break;
		}
		if ($this->type !== 'c_brace')
			throw new exception('read_array : unexpected type "%s" token "%s" expecting closing brace',$this->type,$this->token);
		$this->_read_next();
		return $data;
	}

	protected function _read_value()
	{
		if ($this->type === 'o_bracket')
			return $this->_read_array();
		if ($this->type === 'o_brace')
			return $this->_read_object();
		switch ($this->type)
		{
			case 'int':
				$data = (int)$this->token;
				break;
			case 'str':
				$data = backuppc::perl2utf8($this->token);
				break;
			case 'null':
			case 'other':
			default:
				$data = null;
				break;
		}
		$this->_read_next();
		return $data;
	}

	public function parse(string $code)
	{
		$this->code = $code;
		$this->position = 0;
		$this->length = strlen($code);
		$this->_read_next();
		return $this->_read_value();
	}
}
