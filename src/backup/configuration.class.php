<?php

namespace backup;

use tools\data\map;

class configuration extends map
{
	protected static $rules = [
		['|^(\s+)|','ignore'],
		['|^(#[^\n]*)\n|','ignore'],
		['|^,|','comma'],
		['|^;|','semic'],
		['|^[\[{]|','o_bracket'],
		['|^[\]}]|','c_bracket'],
		['|^(\d+)|','int'],
		['|^"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|','str'],
		['|^\'([^\'\\\\]*(?:\\\\.[^\'\\\\]*)*)\'|','str'],
		['|^\$Conf{([^}]+)}\s*=|','conf']
	];

	protected $configuration;
	protected $position;
	protected $length;
	protected $token;
	protected $type;

	public function __construct(string $configuration)
	{
		$this->configuration = $configuration;
		$this->position = 0;
		$this->length = strlen($configuration);
		$this->data = [];
		$this->_parse();
	}

	protected function _sample()
	{
		return substr($this->configuration,$this->position,10);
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
				if (preg_match($rule[0],substr($this->configuration,$this->position),$matches))
				{
					$this->position += strlen($matches[0]);
					$this->token = $matches[1] ?? '';
					$this->type = $rule[1];
					break;
				}
			}
//			_bootstrap::debug('position : %d, type : \'%s\', token : \'%s\''.PHP_EOL,$this->position,$this->type,$this->token);
		}
		while ($this->type === 'ignore');
		if (($this->position < $this->length) && ($this->type === null))
			throw new exception(sprintf('Error Processing Configuration on %d : %s',$this->position,$this->_sample()), 1);
	}

	protected function _read_array()
	{
		$data = [];
		$this->_read_next();
		while ($this->position < $this->length)
		{
			if ($this->type === 'c_bracket')
				break;
			switch ($this->type)
			{
				case 'int':
					$data[] =  (int)$this->token;
					break;
				case 'str':
					$data[] = preg_replace('|\\\\([\'\\\\])|','${1}',$this->token);
					break;
				default:
					throw new exception(sprintf('Error Processing Configuration on %d : %s',$this->position,$this->_sample()), 1);
			}
			$this->_read_next();
			if ($this->type === 'comma')
				$this->_read_next();
			elseif ($this->type === 'c_bracket')
				break;
			else
				throw new exception(sprintf('comma or closing bracket expected at %d : %s',$this->position,$this->_sample()), 1);
		}
		$this->_read_next();
		return $data;
	}

	protected function _read_conf(string $key)
	{
		$this->_read_next();
		switch ($this->type)
		{
			case 'o_bracket':
				$this->data[$key] = $this->_read_array();
				break;
			case 'int':
				$this->data[$key] = (int)$this->token;
				$this->_read_next();
				break;
			case 'str':
				$this->data[$key] = preg_replace('|\\\\([\'\\\\])|','${1}',$this->token);
				$this->_read_next();
				break;
			default:
				throw new exception(sprintf('Error Processing Configuration on %d : %s',$this->position,$this->_sample()), 1);
		}
		if ($this->type === 'semic')
			$this->_read_next();
		else
			throw new exception(sprintf('semicolon expected at %d : %s',$this->position,$this->_sample()), 1);
	}

	protected function _parse()
	{
		$this->_read_next();
		while ($this->position < $this->length)
		{
			switch ($this->type)
			{
				case 'conf':
					$this->_read_conf($this->token);
					break;
				default:
					throw new exception(sprintf('Configuration directive expected at %d : \'%s\'',$this->position,$this->_sample()), 1);
			}
		}
		return $this->data;
	}

	public function __toString()
	{
		$contents = '';
		foreach ($this->data as $key => $value)
		{
			$contents .= sprintf('$Conf{%s} = ',$key);
			if (is_array($value))
			{
				$contents .= '[';
				$comma = '';
				foreach ($value as $string)
				{
					$contents .= sprintf('%s\'%s\'',$comma,addcslashes($string,'\'\\'));
					$comma = ',';
				}
				$contents .= '];'.PHP_EOL;
			}
			elseif (is_string($value))
				$contents .= sprintf('\'%s\';'.PHP_EOL,addcslashes($value,'\'\\'));
			else
				$contents .= sprintf('%d;'.PHP_EOL,$value);
		}
		return $contents;
	}
}
