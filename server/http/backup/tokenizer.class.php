<?php

namespace backup;

class tokenizer
{
	protected $rules;
	protected $index;
	protected $length;
	protected $string;
	public $token;
	public $type;

	public function __construct($rules)
	{
		$this->rules = $rules;
		$this->index = 0;
		$this->length = 0;
		$this->string = '';
	}

	public function next()
	{
		$this->token = null;
		$this->type = null;
		if ($this->index >= $this->length)
			return;
		foreach ($this->rules as $rule)
		{
			if (preg_match($rule[0],substr($this->string,$this->index),$matches))
			{
				$this->index += strlen($matches[0]);
				if ($rule[1] === null)
					continue;					
				if (isset($matches[1]))
					$this->token = $matches[1];
				$this->type = $rule[1];
				break;
			}
		}
//		error_log(sprintf("token : %s => %s\n",$this->type,$this->token),3,'/etc/backuppc/token.txt');
	}

	public function index()
	{
		return $this->index;
	}

	public function head()
	{
		return substr($this->string,$this->index,11);
	}

	public function parse($string)
	{
//		error_log(sprintf("string : %s\n",$string),3,'/etc/backuppc/token.txt');
		$this->index = 0;
		$this->length = strlen($string);
		$this->string = $string;
		$this->next();
	}
}
