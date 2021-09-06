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
		'/status' => '_service_status',
		'/infos' => '_service_infos'
	];
	protected static $stdin;
	protected static $session;
	protected static $certificate_id;
	protected static $backup_id;
	protected static $memcached;
	protected static $username = null;

	protected static function _send($data)
	{
		echo json_encode($data).PHP_EOL;
	}

	public static function _message(string $type, string $message, string ...$args)
	{
		if (count($args) === 0)
			self::_send(['name' => $type, 'data' => $message]);
		else
			self::_send(['name' => $type, 'data' => vsprintf($message,$args)]);
	}

	protected static function _get_ip()
	{
		return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
	}

	protected static function _check_ping(string $ip) : bool
	{
		return @exec(sprintf('ping -c 1 -n -W 1 %s',$ip),$output,$code) && ($code === 0);
	}

	protected static function _check_tcp(string $ip, string $port) : bool
	{
		return @fclose(fsockopen($ip, $port, $error_code, $error_message, 1));
	}

	protected static function _check_ssh_rsync(string $ip, string $backup_id = null) : bool
	{
		$output = [];
		if ($backup_id === null)
			$user = self::$username;
		else
			$user = dynhosts::user($backup_id);
		return (@exec($com = sprintf('ssh -o StrictHostKeyChecking=no -o ConnectTimeout=1 %s@%s "rsync --version"',$user,$ip),$output,$code) !== false)
			&& ($code !== 255)
			&& (count($output) > 0)
			&& preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$output[0]);
	}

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
		{
			self::_message('message','sauvegarde impossible vous n\'êtes pas propriétaire du compte');
			return false;
		}
		if ($backup_id !== self::$certificate_id)
		{
			self::_message('message','sauvegarde impossible l\'IP de ce compte ne peut être déterminée.');
			return false;
		}
		dynhosts::update($backup_id,self::_get_ip());
		$command = sprintf('%s/BackupPC_dump -i %s',conf::get('BACKUPPC_BIN_PATH'),$backup_id);
		self::_exec($command,
			function($stream) {
				while (strlen($line = stream_get_line($stream,0,PHP_EOL)) > 0)
				{
					if (strncmp($line,'dump failed: DumpPreUserCmd returned error',42) === 0)
						websocketd::_message('message','Votre quota est épuisé.');
				}
			},
			function($stream) { echo stream_get_contents($stream).PHP_EOL; }
		);
		quota::set(self::$username);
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
		quota::set(self::$username);
	}

	protected static function _service_restore(string $backup_id)
	{
		// TODO
	}

	protected static function _service_zipCreate()
	{
		$data = json_decode(fgets(self::$stdin),true);
		self::_send($data);
		if (! backuppc::user_own(self::$username,$data['backup_id']))
		{
			self::_message('error','unauthorized');
			return false;
		}
		$command = sprintf('%s/BackupPC_zipCreate -h %s -n %s -s \'%s\'',conf::get('BACKUPPC_BIN_PATH'),$data['backup_id'],$data['backup_num'],urldecode($data['share']));
		foreach ($data['paths'] as $path)
			$command .= sprintf(' \'%s\'',str_replace('\'','\'"\'"\'',$path));
		self::_message('log',$command);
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
					self::_message('log',stream_get_contents($read[0]));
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

	protected static function _command_status($value)
	{
		self::$backup_id = strtolower($value);
	}

	protected static function _command_host($value)
	{
		if ($value === null)
		{
			self::_message('error','identifiant de sauvegarde manquant');
			return false;
		}
		$backup_id = strtolower($value);
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			self::_message('error','non autorisé');
			return false;
		}
		$ip = self::_get_ip();
		self::_send([
			'name' => 'host',
			'data' => [
				'current' => ($backup_id === self::$certificate_id)?$ip:'inconnue',
				'static' => dynhosts::static_ip($backup_id),
				'user' => dynhosts::user($backup_id),
				'can_save' => self::_check_ping($ip)
					&& self::_check_tcp($ip,22)
					&& self::_check_ssh_rsync($ip,$backup_id)
			]
		]);
	}

	protected static function _service_status()
	{
		$next_wakeup = 0;
		$backup_id = null;
		$command = null;
		$job_backup_id = null;
		$job = false;
		while (true)
		{
			if ($next_wakeup < time())
			{
				$infos = backuppc::get_infos();
				$next_wakeup = (int)$infos['nextWakeup'];
				self::_send(['name' => 'next_wakeup','data' => $next_wakeup]);
			}
			$wait = ($job === false)?$next_wakeup - time() + 1:1;
			self::_message('log','J\'écoute (%d secondes).',$wait);
			stream_set_blocking(STDIN,0);
			$read = [STDIN];
			$write = [];
			$except = [];
			$changed = @stream_select($read,$write,$except,$wait);
			if ($changed === false)
				throw new Exception('erreur stream select');
			if ($changed > 0)
			{
				$content = stream_get_contents(STDIN);
				$messages = explode(PHP_EOL,trim($content));
				foreach ($messages as $message)
				{
					$data = json_decode($message,true);
					if ($data === null)
					{
						self::_message('error','erreur de syntaxe JSON.');
						continue;
					}
					if (! isset($data['command']))
						self::_message('error','aucune commande.');
					$method = sprintf('_command_%s',$data['command']);
					if (method_exists(__CLASS__,$method))
						self::$method($data['value'] ?? null);
					else
						self::_message('error','commande inconnue.');
				}
			}
			if (self::$backup_id !== null)
			{
				if (($job !== false) && ($job_backup_id === self::$backup_id))
				{
					$job = posix_getpgid($pid);
					if ($job === false)
					{
						$status = backuppc::get_status(self::$backup_id);
						$status['quota'] = quota::get(self::$username);
						$status['authorized'] = (int)conf::get('MAX_QUOTA');
						self::_send(['name' => 'status','data' => $status]);
					}
					elseif ($status['state'] === 'Status_backup_starting')
					{
						$status['state'] = 'Status_backup_in_progress';
						self::_send(['name' => 'status','data' => $status]);
					}
				}
				else
				{
					$status = backuppc::get_status(self::$backup_id);
					$status['quota'] = quota::get(self::$username);
					$status['authorized'] = (int)conf::get('MAX_QUOTA');
					self::_send(['name' => 'status','data' => $status]);
					if ($status['Job'] !== null)
					{
						$pid = $data['Job']['pid'];
						self::_message('log','pid:%s',$pid);
						$job = posix_getpgid($pid);
						$job_backup_id = self::$backup_id;
					}
					else
						$job = false;
				}
			}
		}
		self::_message('log','Au revoir.');
	}

	protected static function _service_infos()
	{
		printf("backup_id:%s\n",self::$certificate_id);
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
			self::$certificate_id = $_SERVER['HTTP_BACKUP_ID'] ?? null;
			self::$memcached = new \Memcached();
			self::$memcached->addServer('127.0.0.1',11211);
			self::$session = new session(
				new memcached(self::$memcached,7200,'BackupPC_session'),
				new cookie('BackupPC_session',7200,'backup.osug.fr'));
			self::$session->start();
			if (! isset(self::$session['username']))
			{
				self::_message('unauthorized','accès refusé.');
				return false;
			}
			self::$username = self::$session['username'];
			$method = self::$services[$path];
			$result = self::$method($data);
			fclose(self::$stdin);
			return $result;
		}
		else
		{
			self::_message('error','service non reconnu.');
			return false;
		}
	}
}
