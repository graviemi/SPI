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
		'/trash' => '_service_trash',
		'/zipCreate' => '_service_zipCreate',
		'/status' => '_service_status',
		'/infos' => '_service_infos'
	];
	protected static $stdin;
	protected static $session;
	protected static $certificate_cn;
	protected static $language = 'en_US';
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

	protected static function _exec(string $command, callable $stdout, callable $stderr) : int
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
			return proc_close($process);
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
		if ($backup_id !== self::$certificate_cn)
		{
			self::_message('message','sauvegarde impossible l\'IP de ce compte ne peut être déterminée.');
			return false;
		}
		dynhosts::update($backup_id,network::get_ip());
		$command = sprintf('%s/BackupPC_dump -i %s',conf::get('BACKUPPC_BIN_PATH'),$backup_id);
		self::_exec($command,
			function($stream) {
				while (strlen($line = stream_get_line($stream,0,PHP_EOL)) > 0)
				{
					if (strncmp($line,'dump failed: DumpPreUserCmd returned error',42) === 0)
						websocketd::_message('message','Votre quota est épuisé.');
					elseif ($line === 'incr backup complete')
						websocketd::_message('message','Sauvegarde terminée.');
				}
			},
			function($stream) { websocketd::_message('log',stream_get_contents($stream)); }
		);
		quota::set(self::$username);
	}

	protected static function _delete(string $path) : int
	{
		if (! backuppc::user_own(self::$username,$path))
		{
			self::_message('error','unauthorized : '.$path);
			return false;
		}
		self::_message('log','path :'.$path);
		if (preg_match('|^([^/]+)/(\d+)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2]);
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]));
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)(/.*)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s "%s"',conf::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]),addcslashes($matches[4],'"'));
		else
			return false;
		self::_message('log','command : '.$command);
		return self::_exec($command, function($stream) {}, function($stream) { echo stream_get_contents($stream); });
	}

	/* vide la corbeille (suppression de tous les chemins dans la corbeille) */
	protected static function _service_trash()
	{
		// récupération de la liste des chemins à supprimer
		$paths = json_decode(fgets(self::$stdin),true);
//		self::_message('log',print_r($paths,true));
		foreach ($paths as $path)
		{
//			self::_message('log','current :'.$path);
			// le chemin contient une étoile à la place du numéro de sauvegarde
			// suppression du fichier dans toutes les sauvegardes.
			if (preg_match('|^([^/]+)/\*/(.*)$|',$path,$matches))
			{
				$list = backuppc::read_backups($matches[1]);
				usort($list, function($a,$b) {return (int)$b['num'] - (int)$a['num'];});
				foreach ($list as $backup)
					self::_message('log','code :'.self::_delete(sprintf('%s/%d/%s',$matches[1],(int)$backup['num'],$matches[2])));
			}
			else // suppression d'une version spécifique d'un fichier.
				self::_message('log','code :'.self::_delete($path));
		}
		quota::set(self::$username);
	}

	protected static function _service_restore(string $backup_id)
	{
		// TODO
	}

	protected static function _service_zipCreate()
	{
		$data = json_decode(fgets(self::$stdin),true);
		if (! backuppc::user_own(self::$username,$data['backup_id']))
		{
			self::_message('error','unauthorized');
			return false;
		}
		$command = sprintf('%s/BackupPC_zipCreate -h %s -n %s -s \'%s\'',conf::get('BACKUPPC_BIN_PATH'),$data['backup_id'],$data['backup_num'],urldecode($data['share']));
		foreach ($data['paths'] as $path)
			$command .= sprintf(' \'%s\'',str_replace('\'','\'"\'"\'',$path));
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
			self::_message('error','missing backup id');
			return false;
		}
		$backup_id = strtolower($value);
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			self::_message('error','unauthorized');
			return false;
		}
		self::_send([
			'name' => 'host',
			'data' => [
				'connected_user' => self::$username,
				'is_current' => $is_current = ($backup_id === self::$certificate_cn),
				'current_ip' => $current_ip = network::get_ip(),
				'static_ip' => $static_ip = dynhosts::static_ip($backup_id) ?? lang::_('unknown'),
				'backup_ip' => $backup_ip = ($is_current)?$current_ip:$static_ip,
				'user' => ($user = dynhosts::user($backup_id)) ?? lang::_('unknown'),
				'cert_cn' => self::$certificate_cn ?? lang::_('no_cert'),
				'backup_id' => $backup_id,
				'ping' => $ping = network::check_ping($backup_ip),
				'tcp' => $tcp = network::check_tcp($backup_ip,22),
				'ssh' => $ssh = ($tcp && ($user !== null) && (($code = network::check_ssh_rsync($backup_ip,$user,$version)) !== 255)),
				'rsync' => ($ssh && ($rsync = ($code === 0)))?$version:lang::_('missing'),
				'can_save' => $ping && $ssh && $rsync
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
			$time = time();
			if ($next_wakeup < $time)
			{
				$infos = backuppc::get_infos();
				$next_wakeup = (int)($infos['nextWakeup'] ?? 0);
				self::_send(['name' => 'next_wakeup','data' => $next_wakeup]);
			}
			$wait = ($job === false)?$next_wakeup - $time + 1:1;
//			self::_message('log','J\'écoute (%d secondes).',$wait);
			stream_set_blocking(STDIN,0);
			$read = [STDIN];
			$write = [];
			$except = [];
			$changed = @stream_select($read,$write,$except,$wait);
			if ($changed === false)
				throw new exception('erreur stream select');
			if ($changed > 0)
			{
				$content = stream_get_contents(STDIN);
				$messages = explode(PHP_EOL,trim($content));
				foreach ($messages as $message)
				{
					$data = json_decode($message,true);
					if (json_last_error() !== JSON_ERROR_NONE)
					{
						self::_message('error','erreur de syntaxe JSON.');
						continue;
					}
					if (! isset($data['command']))
						self::_message('error','no command');
					$method = sprintf('_command_%s',$data['command']);
					if (method_exists(__CLASS__,$method))
						self::$method($data['value'] ?? null);
					else
						self::_message('error','unknown command');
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
						$status['quota'] = quota::get(self::$username)[0];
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
					$status['quota'] = quota::get(self::$username)[0];
					$status['authorized'] = (int)conf::get('MAX_QUOTA');
					self::_send(['name' => 'status','data' => $status]);
					if ($status['Job'] !== null)
					{
						$pid = $status['Job']['pid'] ?? null;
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
		printf("backup_id:%s\n",self::$certificate_cn);
		printf("backup_id:%s\n",self::$backup_id);
		printf("username:%s\n",self::$username);
		print_r($_SERVER);
		echo PHP_EOL;
	}

	public static function response(string $path, string $language)
	{
		self::$language = $language;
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
			self::$certificate_cn = strtolower($_SERVER['HTTP_BACKUP_ID']) ?? null;
			self::$memcached = new \Memcached();
			self::$memcached->addServer('127.0.0.1',11211);
			self::$session = new session(
				new memcached(self::$memcached,7200,'BackupPC_session'),
				new cookie('BackupPC_session',7200,'backup.osug.fr'));
			self::$session->start();
			if (! isset(self::$session['username']))
			{
				self::_message('unauthorized','unauthorized access');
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
			self::_message('error','unknown service');
			return false;
		}
	}
}
