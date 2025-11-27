<?php

namespace backup;

use oTools\data\map;

class configurationFile extends map
{
	protected $backup_id;
	protected $path;

	public function __construct(string $backup_id, string|null $system = null)
	{
		$this->backup_id = $backup_id;
		$this->path = sprintf('%s/pc/%s.pl',_bootstrap::get('BACKUPPC_CONF_PATH'),$backup_id);
		if (is_file($this->path))
		{
			$parser = new configurationParser();
			$this->data = $parser->parse(file_get_contents($this->path));
		}
		elseif ($system !== null)
		{
			$this->data = [];
			if (is_file($path = sprintf('%s/defaults/%s.php',__DIR__,$system)))
				$this->data = require $path;
		}
		else
			throw new exception('configuration file does not exists for %s',$this->backup_id);
	}

	public function write()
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
					$contents .= sprintf('%s\'%s\'',$comma,addcslashes(backuppc::utf82perl($string),'\\\''));
					$comma = ',';
				}
				$contents .= '];'.PHP_EOL;
			}
			elseif (is_string($value))
			{
				if ($value[0] === '{')
					$contents .= sprintf('%s;'.PHP_EOL,$value);
				else
					$contents .= sprintf('\'%s\';'.PHP_EOL,addcslashes(backuppc::utf82perl($value),'\\\''));
			}
			else
				$contents .= sprintf('%d;'.PHP_EOL,$value);
		}
		file_put_contents($this->path,$contents);
	}
}
