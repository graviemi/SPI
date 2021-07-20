<?php

namespace backup;

use tools\session,
	tools\session\cookie,
	tools\session\memcached;

class websocketd
{
	protected static $services = [
		'/dump' => '_service_dump',
		'/delete' => '_service_delete',
		'/zipCreate' => '_service_zipCreate',
		'/infos' => '_service_infos'
	];
	protected static $stdin;
	protected static $session;
	protected static $backup_id;
	protected static $memcached;
	protected static $username = null;

	protected static function _exec(string $command, callable $stdout, callable $stderr) : bool
	{
		$descriptors = [['pipe','r'],['pipe','w'],['pipe','w']];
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
			return true;
		}
		else
			throw new Exception('échec proc_open');
	} 

	protected static function _service_dump(string $backup_id)
	{
		if (! backuppc::user_own(self::$username,$backup_id))
			return;
		dynhosts::update(self::$backup_id,$_SERVER['HTTP_X_FORWARDED_FOR'],self::$username);
		$descriptors = [['pipe','r'],['pipe','w'],['pipe','w']];
		$command = sprintf('%s/BackupPC_dump -i %s',conf::get('BACKUPPC_BIN_PATH'),$backup_id);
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
//			pas utile fait parti du script BackupPC_dump
//			quota::set(self::$username);
			return true;
		}
		else
		{
			echo 'proc_open failed'.PHP_EOL;
			return false;
		}
	}

	protected static function _service_delete(string $path)
	{
		$path = base64_decode($path);
		if (preg_match('|^([^/]+)/(\d+)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2]);
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]));
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)(/.*)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s %s',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]),$matches[4]);
		else
			return false;
		self::_exec($command, function($stream) {}, function($stream) { echo stream_get_contents($stream); });
		echo PHP_EOL;
		quota::set(self::$username);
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
		{
			echo 'échec proc_open'.PHP_EOL;
			return false;
		}
	}

	protected static function _service_zipCreate()
	{
		$data = json_decode(fgets(self::$stdin),true);
		if (! backuppc::user_own(self::$username,$data['backup_id']))
		{
			echo 'unauthorized'.PHP_EOL;
			return false;
		}
		$command = sprintf('%s/BackupPC_zipCreate -h %s -n %s -s \'%s\'',conf::get('BACKUPPC_BIN_PATH'),$data['backup_id'],$data['backup_num'],urldecode($data['share']));
		foreach ($data['paths'] as $path)
			$command .= sprintf(' \'%s\'',$path);
		$path = sprintf('%s/tmp/%s-%s%s-%s.zip',conf::get('BACKUPPC_TOP_PATH'),$data['backup_id'],$data['backup_num'],strtr(urldecode($data['share']),'/','-'),date('YmdHis'));
		if (! is_dir(dirname($path)))
			mkdir(dirname($path));
		$descriptors = [['pipe','r'],['file',$path,'c'],['pipe','w']];
		if (is_resource($process = proc_open($command,$descriptors,$pipes)))
		{
			$status = proc_get_status($process);
			while (($status !== false) && $status['running'])
			{
				$read = [$pipes[2]];
				$write = [];
				$except = [];
				$changed = stream_select($read,$write,$except,30);
				if ($changed === false)
					throw new Exception('erreur stream select');
				if ($changed > 0)
					printf('{"error":"%s"}%s',addcslashes(stream_get_contents($read[0]),'"'),PHP_EOL);
				$status = proc_get_status($process);
			}
			foreach ($pipes as $pipe)
				fclose($pipe);
			proc_close($process);
			return true;
		}
		else
			throw new Exception('failed zipCreate proc_open');
	}

	protected static function _service_infos()
	{
		printf("backup_id:%s\n",self::$backup_id);
		printf("username:%s\n",self::$username);
		print_r($_SERVER);
		echo PHP_EOL;
	}

	public static function response(string $path)
	{
		$data = null;
		if (preg_match('|^(/[^:]+):(.*)$|',$path,$matches))
		{
			$path = $matches[1];
			$data = $matches[2] ?? null;
		}
		if (isset(self::$services[$path]))
		{
			self::$stdin = fopen('php://stdin','r');
			if (isset($_SERVER['HTTP_COOKIE']) && preg_match('|^BackupPC_session=(.*)$|',$_SERVER['HTTP_COOKIE'],$matches))
				$_COOKIE['BackupPC_session'] = $matches[1];
			else
				return false;
			self::$backup_id = $_SERVER['HTTP_BACKUP_ID'] ?? null;
			self::$memcached = new \Memcached();
			self::$memcached->addServer('127.0.0.1',11211);
			self::$session = new session(
				new memcached(self::$memcached,7200,'BackupPC_session'),
				new cookie('BackupPC_session',7200,'backup.osug.fr'));
			self::$session->start();
			if (! isset(self::$session['username']))
				return false;
			self::$username = self::$session['username'];
			$method = self::$services[$path];
			$result = self::$method($data);
			fclose(self::$stdin);
			return $result;
		}
		else
		{
			echo 'unknown service'.PHP_EOL;
			return false;
		}
	}
}
