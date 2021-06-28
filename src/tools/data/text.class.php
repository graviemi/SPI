<?php

namespace tools\data;

class text
{
	protected $contents;
	protected $length;
	protected $position;

	public function __construct($contents)
	{
		$this->contents = $contents;
		$this->length = strlen($contents);
		$this->position = 0;
	}

	public function rewind()
	{
		$this->position = 0;
	}

	public function isEnd()
	{
		return $this->position >= $this->length;
	}

	public function getLine()
	{
		if ($this->isEnd())
			return null;
		if (($next = strpos($this->contents,PHP_EOL,$this->position + 1)) !== false)
		{
			$line = substr($this->contents,$this->position,$next - $this->position);
			$this->position = $next;
		}
		else
		{
			$line = substr($this->contents,$this->position);
			$this->position = $this->length;
		}
		return $line;
	}
}
