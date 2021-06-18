<?php

namespace backup;

class websocketd
{
	protected static $services = [
		'/dump' => '_service_dump',
		'/infos' => '_service_infos'
	];
	protected static $stdin;

	protected static function _exec(string $command, callable $f)
	{

	} 

	protected static function _service_dump(string $backup_id)
	{
		dynhosts::update($backup_id,$_SERVER['HTTP_X_FORWARDED_FOR'],'graviemi');
		$descriptors = [['pipe','r'],['pipe','w'],['pipe','w']];
		$command = sprintf('%s/BackupPC_dump -f %s',conf::get('BACKUPPC_BIN_PATH'),$backup_id);
		if (is_resource($process = proc_open($command,$descriptors,$pipes)))
		{
			$status = proc_get_status($process);
			while (($status !== false) && $status['running'])
			{
				$read = [$pipes[1],$pipes[2]];
				$write = [];
				$except = [];
				$changed = stream_select($read,$write,$except,30);
				if ($changed === false)
					echo 'error : erreur stream select'.PHP_EOL;
				elseif ($changed > 0)
				{
					foreach ($read as $stream)
					{
						echo "ligne : ".trim(stream_get_line($stream,0,PHP_EOL)).PHP_EOL;
/*						if ($stream === $pipes[1])
						elseif ($stream === $pipes[2])
						{
							$line = trim(fgets($pipes[2]));
							if (strncmp($line,'cwd=',4) === 0)
								$this->_json_output('prompt',substr($line,4).' # ');
							else
								$this->_json_output('error',$line);
						}
						else
							break 2;*/
//						$this->_json_output('error','fin foreach');
					}
				}
				$status = proc_get_status($process);
			}
			proc_close($process);
		}
		else
			echo 'échec proc_open'.PHP_EOL;
	}

	protected static function _service_restore(string $backup_id)
	{
		dynhosts::update($backup_id,$_SERVER['HTTP_X_FORWARDED_FOR'],'graviemi');
		$descriptors = [['pipe','r'],['pipe','w'],['pipe','w']];
		$command = sprintf('%s/BackupPC_dump -f %s',conf::get('BACKUPPC_BIN_PATH'),$backup_id);
		if (is_resource($process = proc_open($command,$descriptors,$pipes)))
		{
			$status = proc_get_status($process);
			while (($status !== false) && $status['running'])
			{
				$read = [$pipes[1],$pipes[2]];
				$write = [];
				$except = [];
				$changed = stream_select($read,$write,$except,30);
				if ($changed === false)
					echo 'error : erreur stream select'.PHP_EOL;
				elseif ($changed > 0)
				{
					foreach ($read as $stream)
					{
						echo "ligne : ".trim(stream_get_line($stream,0,PHP_EOL)).PHP_EOL;
/*						if ($stream === $pipes[1])
						elseif ($stream === $pipes[2])
						{
							$line = trim(fgets($pipes[2]));
							if (strncmp($line,'cwd=',4) === 0)
								$this->_json_output('prompt',substr($line,4).' # ');
							else
								$this->_json_output('error',$line);
						}
						else
							break 2;*/
//						$this->_json_output('error','fin foreach');
					}
				}
				$status = proc_get_status($process);
			}
			proc_close($process);
		}
		else
			echo 'échec proc_open'.PHP_EOL;
	}

	protected static function _service_zipCreate()
	{
		$data = json_decode(file_get_contents('php://input'),true);
		if (! backuppc::user_own(self::$username,$data['backup_id']))
		{
			HTTP::json_message(403,'non autorisé.');
			return;
		}
		if (! isset(self::$pack_type[$data['type']]))
			throw new exception('type \'%s\' inconnu.',$data['type']);
		$command = sprintf('%s/%s -h %s -n %s -s \'%s\'',conf::get('BACKUPPC_BIN_PATH'),self::$pack_type[$data['type']],$data['backup_id'],$data['backup_num'],urldecode($data['share']));
		foreach ($data['paths'] as $path)
			$command .= sprintf(' \'%s\'',$path);
		if (! is_dir($path = sprintf('%s/jobs',conf::get('HTTP_ROOT'))))
			mkdir($path,0700,true);
//		printf('%s/job.sh "%s" "%s/%s_%s" &',dirname(__DIR__),$command,$path,self::$username,$id = uniqid());
//		return;
		if (exec(sprintf('%s/job.sh "%s" "%s/%s_%s.%s" > /dev/null &',dirname(__DIR__),$command,$path,self::$username,$id = self::_uniq_id(),$data['type'])) === false)
			throw new exception('échec de l\'execution de \'%s\'.',$command);
		echo json_encode(['id' => $id]);
	}

	protected static function _service_infos()
	{
		print_r($_SERVER);
		echo PHP_EOL;
	}

	public static function response(string $uri)
	{
		$path = (parse_url($uri))['path'];
		$data = null;
/*		self::$username = $_SERVER['AUTHENTICATE_UID'] ?? null;
		self::$backup_id = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;*/
		if (preg_match('|^(/[^:]+):(.*)$|',$path,$matches))
		{
			$path = $matches[1];
			$data = $matches[2] ?? null;
		}
		if (isset(self::$services[$path]))
		{
			self::$stdin = fopen('php://stdin','r');
			$method = self::$services[$path];
			self::$method($data);	
		}
	}
}
