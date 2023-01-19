<?php

namespace tools;

class shell
{
	public static function escape_single_quoted(string $string) : string
	{
		return str_replace('\'','\'"\'"\'',$string);
	}

	public static function exec(string $command, callable $stdout, callable $stderr) : int
	{
		$descriptors = [['pipe','r'],['pipe','w'],['pipe','w']];
		if (is_resource($process = proc_open($command,$descriptors,$pipes)))
		{
			stream_set_blocking($pipes[1],false);
			stream_set_blocking($pipes[2],false);
			$status = proc_get_status($process);
			while (($status !== false) && $status['running'])
			{
				$read = [$pipes[1],$pipes[2]];
				$write = [];
				$except = [];
				$changed = stream_select($read,$write,$except,30);
				if ($changed === false)
					throw new Exception('erreur stream select');
				if ($changed > 0)
				{
					foreach ($read as $stream)
					{
						if ($stream === $pipes[1])
							$stdout($stream);
						elseif ($stream === $pipes[2])
							$stderr($stream);
						else
							break 2;
					}
				}
				$status = proc_get_status($process);
			}
			foreach ($pipes as $pipe)
				fclose($pipe);
			proc_close($process);
			return (int)$status['exitcode'];
		}
		else
			throw new exception('échec proc_open \'%s\'',$command);
	} 

}