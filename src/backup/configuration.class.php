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
		['|^{|','o_brace'],
		['|^}|','c_brace'],
		['|^\[|','o_bracket'],
		['|^\]|','c_bracket'],
		['|^(\d+)|','int'],
		['|^"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|','str'],
		['|^\'([^\'\\\\]*(?:\\\\.[^\'\\\\]*)*)\'|','str'],
		['|^\$Conf{([^}]+)}\s*=|','conf'],
		['|^([^{}]+)|','other']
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
		return substr($this->configuration,$this->position - 10,9)
			.'>'.substr($this->configuration,$this->position,1)
			.'<'.substr($this->configuration,$this->position + 1, 9);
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
			throw new exception(sprintf('Error Processing Configuration on character %d : %s',$this->position,$this->_sample()), 1);
	}

	protected function _read_value()
	{
		if ($this->type === 'int')
			$value = (int)$this->token;
		elseif ($this->type === 'str')
			$value = preg_replace('|\\\\([\'\\\\])|','${1}',$this->token);
		else
			throw new exception('Error Processing Configuration value expected on character %d : %s',$this->position,$this->_sample());
		$this->_read_next();
		return $value; 
	}

	protected function _read_array()
	{
		$data = [];
		$this->_read_next();
		if ($this->type !== 'c_bracket')
		{
			$data[] = $this->_read_value();
			while ($this->type === 'comma')
			{
				$this->_read_next();
				$data[] = $this->_read_value();
			}
		}
		if ($this->type !== 'c_bracket')
			throw new exception('comma or closing bracket expected on character %d : %s',$this->position,$this->_sample());
		$this->_read_next();
		return $data;
	}

	protected function _read_other()
	{
		if (preg_match('|^([^{}]+)|',substr($this->configuration,$this->position),$matches))
		{
			$this->position += strlen($matches[0]);
			$this->token = $matches[1] ?? '';
			$this->type = 'other';
		}
		elseif (substr($this->configuration,$this->position,1) === '{')
		{
			$this->position += 1;
			$this->type = 'o_brace';
		}
		elseif (substr($this->configuration,$this->position,1) === '}')
		{
			$this->position += 1;
			$this->type = 'c_brace';
		}
		else
			throw new exception(sprintf('Error Processing Configuration on character %d : %s',$this->position,$this->_sample()), 1);
	}

	protected function _read_accolade()
	{
		$data = '{';
		$this->_read_other();
		while (($this->position < $this->length) && ($this->type !== 'c_brace'))
		{
			if ($this->type === 'o_brace')
				$data .= $this->_read_accolade();
			else
				$data .= $this->token;
			$this->_read_other();
		}
		if ($this->type !== 'c_brace')
			throw new exception('unexpected end');
		return $data.'}';
	}

	protected function _read_conf(string $key)
	{
		$this->_read_next();
		if ($this->type === 'o_bracket')
			$this->data[$key] = $this->_read_array();
		elseif ($this->type === 'o_brace')
		{
			$this->data[$key] = $this->_read_accolade();
			$this->_read_next();
		}
		else
			$this->data[$key] = $this->_read_value();
		if ($this->type !== 'semic')
			throw new exception(sprintf('semicolon expected on character %d : %s',$this->position,$this->_sample()), 1);
		$this->_read_next();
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
					throw new exception(sprintf('Configuration directive expected on character %d : \'%s\'',$this->position,$this->_sample()), 1);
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
			{
				if ($value[0] === '{')
					$contents .= sprintf('%s;'.PHP_EOL,$value);
				else
					$contents .= sprintf('\'%s\';'.PHP_EOL,addcslashes($value,'\'\\'));
			}
			else
				$contents .= sprintf('%d;'.PHP_EOL,$value);
		}
		return $contents;
	}
}
