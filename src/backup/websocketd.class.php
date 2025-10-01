<?php

namespace backup;

use tools\session,
	tools\session\simple,
	tools\session\memcached,
	tools\shell;

class websocketd
{
	protected static $services = [
		'/dump' => '_service_dump',
//		'/delete' => '_service_delete',
		'/trash' => '_service_trash',
		'/zipCreate' => '_service_zipCreate',
		'/status' => '_service_status',
		'/diagnose' => '_service_diagnose'
	];
	protected static $stdin;
	protected static $session;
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
			self::_message('message','not-owner');
			return false;
		}
		$db = _bootstrap::new_rw_db();
		$db->add_dynamic_ip($backup_id,network::get_ip());
		$db->close();
		$output = [];
		$error_code = 0;
		if (@exec(sprintf('/usr/local/BackupPC/bin/BackupPC_serverMesg backup %s %s %s doIncr',$backup_id,$backup_id,self::$username),$output,$error_code))
		{
			if ($error_code !== 0)
				self::_message('error',implode(PHP_EOL,$output));
		}
		else
			self::_message('error','backup request failed');
	}

	protected static function _line(string $tab, string $class, string $txt, string ...$args)
	{
		if (trim($txt) === '')
			return;
//		_bootstrap::debug($txt,...$args);
		echo json_encode([
			'name' => 'line',
			'tag' => $tab,
			'cls' => $class,
			'txt' => vsprintf($txt,$args)
		]).PHP_EOL;
	}

	public static function _output($stream, string $class = 'command-stdout')
	{
		while (($txt = fgets($stream)) !== false)
			self::_line('p',$class,str_replace('%','%%',$txt));
	}

	protected static function _stderr($stream)
	{
		while (($txt = fgets($stream)) !== false)
			self::_line('p','command-stderr',str_replace('%','%%',$txt));
	}

	protected static function _service_diagnose(string $backup_id)
	{
		if (array_search(self::$username,explode(' ',_bootstrap::get('BACKUPPC_ADMINS'))) === false)
		{
			self::_message('error','administrator\'s rights required');
			return false;
		}
		self::_line('p','lead border-bottom text-primary','Search valid host IP');
		$db = _bootstrap::new_ro_db();
		$backup = $db->backup($backup_id);
		self::_line('p','','known host ssh key : %s',$backup['ssh_key']);
		$ips = $db->backup_ips($backup_id);
		$db->close();
		$found = false;
		foreach ($ips as $ip => $data)
		{
			$prefered = null;
			$level = 255;
			$return_code = 0;
			if (! preg_match('|^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$|',$ip))
			{
				self::_line('p','text-danger','invalid IP %s.',$ip);
				continue;
			}
			self::_line('p','text-decoration-underline text-primary','test IP : %s',$ip);
			self::_line('p','text-primary','trying : "ping -c 1 -n -W 1 %s"',$ip);
			$code = shell::exec(sprintf('ping -c 1 -n -W 1 %s',$ip),function ($txt) { self::_output($txt); },function ($txt) { self::_output($txt,'command-stderr'); });
			if ($code !== 0)
			{
				self::_line('p','text-danger','Ping failed.');
				continue;
			}
			else
				self::_line('p','text-success','Ping succeeded.');
			$output = [];
			self::_line('p','text-primary','trying : "ssh-keyscan -T 1 %s"',$ip);
			$code = shell::exec(sprintf('/usr/bin/ssh-keyscan -T 1 %s',$ip),function ($stream) use (&$output) {
				while (($txt = fgets($stream)) !== false)
				{
					$output[] = $txt;
					self::_line('p','command-stdout',str_replace('%','%%',$txt));
				}
			}, function ($stream) { stream_get_contents($stream); });
			if ($code !== 0)
			{
				self::_line('p','text-danger','ssh-keyscan command failed with error code : %d',$code);
				return;
			}
//			self::_line('pre','',print_r($output,true));
			foreach ($output as $line)
			{
				if (preg_match('|^[^ ]+ +([0-9a-z-]+) +([^\s]+)|',$line,$matches)
					&& ($matches[1].$matches[2] === $backup['ssh_key']))
						break 2;
			}
		}
		if ($matches[1].$matches[2] !== $backup['ssh_key'])
		{
			self::_line('p','text-danger','no valid IP found.');
			return;
		}
		self::_line('p','text-success','Valid IP "%s" found.',$ip);
		self::_line('p','lead border-bottom text-primary','SSH connection test');
		$configuration = new configuration(file_get_contents(sprintf('%s/pc/%s.pl',_bootstrap::get('BACKUPPC_CONF_PATH'),$backup_id)));
		self::_line('p','text-primary','trying : "ssh -o ConnectTimeout=1 %s@%s exit"',$backup['ssh_user'],$ip);
		$code = shell::exec(sprintf('ssh -o ConnectTimeout=1 %s@%s exit',$backup['ssh_user'],$ip),function ($stream) { self::_output($stream); },function ($txt) { self::_stderr($txt); });
		if ($code !== 0)
		{
			self::_line('p','text-danger','SSH connection failed.');
			return;
		}
		self::_line('p','text-success','SSH connection succeeded.');
		self::_line('p','lead border-bottom text-primary','Rsync tests');
		$command = sprintf('%s --version',$configuration['RsyncClientPath']  ?? 'rsync');
		self::_line('p','text-primary','trying : "ssh -o ConnectTimeout=1 %s@%s %s"',$backup['ssh_user'],$ip,$command);
		$code = shell::exec(sprintf('ssh -o ConnectTimeout=1 %s@%s "%s"',$backup['ssh_user'],$ip,$command),function ($stream) { self::_output($stream); },function ($txt) { self::_stderr($txt); });
		if ($code !== 0)
		{
			self::_line('p','text-danger','"%s" command not found.',$configuration['RsyncClientPath']  ?? 'rsync');
			return;
		}
		self::_line('p','text-success','found rsync command.');
/*		$configuration = new configuration(file_get_contents(sprintf('%s/pc/%s.pl',_bootstrap::get('BACKUPPC_CONF_PATH'),$backup_id)));
		foreach ($configuration['RsyncShareName'] as $path)
		{
			$code = shell::exec(sprintf('rsync -r --dry-run %s@%s:%s ./',$backup['ssh_user'],$ip,$path),function ($txt) { self::_stdout($txt); },function ($txt) { self::_stderr($txt); });
		}*/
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
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s',_bootstrap::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2]);
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s',_bootstrap::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]));
		elseif (preg_match('|^([^/]+)/(\d+)/([^/]+)(/.*)$|',$path,$matches))
			$command = sprintf('%s/BackupPC_backupDelete -h %s -n %s -s %s "%s"',_bootstrap::get('BACKUPPC_BIN_PATH'),$matches[1],$matches[2],urldecode($matches[3]),addcslashes($matches[4],'"'));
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
		$db = _bootstrap::new_rw_db();
		$db->update_quota(self::$username,backuppc::quota(self::$username));
		$db->close();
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
		$command = sprintf('%s/BackupPC_zipCreate -h %s -n %s -s \'%s\'',_bootstrap::get('BACKUPPC_BIN_PATH'),$data['backup_id'],$data['backup_num'],urldecode($data['share']));
		foreach ($data['paths'] as $path)
			$command .= sprintf(' \'%s\'',str_replace('\'','\'"\'"\'',$path));
		$path = sprintf('%s/tmp/%s-%s%s-%s.zip',_bootstrap::get('BACKUPPC_TOP_PATH'),$data['backup_id'],$data['backup_num'],strtr(urldecode($data['share']),'/','-'),date('YmdHis'));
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
			self::_message('unauthorized',lang::_('session_expired'));
			return false;
		}
		$ip = network::resolv($backup_id,true);
		$ping = ($ip !== null) && network::check_ping($ip);
		$tcp = ($ip !== null) && network::check_tcp($ip,22);
		$code = -1;
		if ($ip !== null)
		{
			$configuration = new configuration(file_get_contents(sprintf('%s/pc/%s.pl',_bootstrap::get('BACKUPPC_CONF_PATH'),$backup_id)));
			$code = network::check_ssh_rsync($ip,network::$backup['ssh_user'],$version,$configuration['RsyncClientPath']  ?? 'rsync');
			if (preg_match('|^(version [^ ]+)|i',$version,$matches))
				$version = $matches[1];
		}
		else
			$version = lang::_('unknown');
		self::_send([
			'name' => 'host',
			'data' => [
				'ip' => $ip,
				'known' => isset(network::$ips[$ip]),
				'used' => network::$ips[$ip]['used'] ?? 0,
				'user' => network::$backup['ssh_user'],
				'ping' => $ping,
				'tcp' => $tcp,
				'ssh' => ($code === 0),
				'rsync' => $version ?? lang::_('missing')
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
			if ($next_wakeup < $time)
			{
				self::_message('error','server is probably down.');
				return ;
			}
			$wait = ($job === false)?$next_wakeup - $time + 1:1;
//			_bootstrap::log_error('J\'écoute (%d secondes).',$wait);
			stream_set_blocking(STDIN,0);
			$read = [STDIN];
			$write = [];
			$except = [];
			$changed = @stream_select($read,$write,$except,$wait);
//			self::_message('log','change : %d',$changed);
			if ($changed === false)
				throw new exception('erreur stream select');
			if ($changed > 0)
			{
				$content = stream_get_contents(STDIN);
//				self::_message('log','content : %s',$content);
				$messages = explode(PHP_EOL,trim($content));
				foreach ($messages as $message)
				{
//					self::_message('log','message : %s',$message);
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
				$db = _bootstrap::new_ro_db();
				$user = $db->user(self::$username);
				$db->close();
				if (($job !== false) && ($job_backup_id === self::$backup_id))
				{
					$job = posix_getpgid($pid);
					if ($job === false)
					{
						$status = backuppc::get_status(self::$backup_id);
						$status['quota'] = $user['quota'];
						$status['authorized'] = $user['max_quota'];
						self::_send(['name' => 'status','data' => $status]);
					}
					else
						self::_send(['name' => 'status','data' => $status]);
				}
				else
				{
					$status = backuppc::get_status(self::$backup_id);
					$status['quota'] = $user['quota'];
					$status['authorized'] = $user['max_quota'];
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
			$session_id = null;
			self::$stdin = fopen('php://stdin','r');
			if (isset($_SERVER['HTTP_COOKIE']))
			{
				$parts = explode(';',$_SERVER['HTTP_COOKIE']);
				foreach ($parts as $parameter)
				{
					if (preg_match('|BackupPC_session=([^ ]+)|',$parameter,$matches))
					{
						$session_id = $matches[1];
						break;
					}
				}
				if ($session_id === null)
				{
					self::_message('unauthorized','no session cookie');
					return false;
				}
			}
			else
			{
				self::_message('unauthorized','no session cookie');
				return false;
			}
			self::$memcached = new \Memcached();
			self::$memcached->addServer('127.0.0.1',11211);
			self::$session = new session(
				new memcached(self::$memcached,7200,'BackupPC_session'),
				new simple($session_id));
			self::$session->start();
			if (! isset(self::$session['username']))
			{
				self::_message('unauthorized','unauthorized access');
				return false;
			}
			self::$username = self::$session['username'];
			try {
				$method = self::$services[$path];
				error_log(sprintf('%s - % 15s % 15s %s %s websocket'.PHP_EOL,date('Y-m-d H:i:s'),network::get_ip(),self::$username ?? 'anonymous',$path,$method),3,'/var/log/BackupPC/access.log');
				$result = self::$method($data);
				fclose(self::$stdin);
				return $result;
			}
			catch (\Exception $e) {
				self::_message('error',$e->getMessage());
			}
		}
		else
		{
			self::_message('error','unknown service');
			return false;
		}
	}
}
