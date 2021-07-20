<?php

namespace backup;

use tools\session,
	tools\session\cookie,
	tools\session\memcached,
	tools\template,
	tools\http\server;

class services
{
	protected static $services = [
		'http' => [],
		'https' => [
			'get' => [
				'/install' => ['_service_install',null,true],
				'/install/win10-host' => ['_service_win10_host','text/plain; charset=us-ascii',true],
				'/install/win10-user' => ['_service_win10_user','text/plain; charset=us-ascii',true],
				'/install/linux-user' => ['_service_linux_user','text/plain; charset=utf-8',true],
				'/install/macos-user' => ['_service_macos_user','text/plain; charset=utf-8',true],
				'/ip' => ['_service_ip','text/plain',false],
				'/infos' => ['_service_infos',null,false],
				'/pubkey' => ['_service_pubkey','text/plain; charset=us-ascii',false],
				'/logout' => ['_service_logout','application/json',true],
				'/backuppc/main' => ['_service_backuppc',null,true],
				'/backuppc/simple' => ['_service_simple',null,true],
				'/backuppc/list' => ['_service_list','application/json',true],
				'/backuppc/list_archives' => ['_service_list_archives','application/json',true],
				'/backuppc/download_archive' => ['_service_download_archive',null,true],
				'/backuppc/delete_archive' => ['_service_delete_archive','application/json',true],
				'/backuppc/state' => ['_service_state','application/json',true],
				'/backuppc/status' => ['_service_status','application/json',true]
			],
			'post' => [
				'/backuppc/main' => ['_service_backuppc',null,true]
			],
			'put' => [
				'/login' => ['_service_login',null,false],
				'/backuppc/catalog' => ['_service_catalog','application/json',true],
				'/record' => ['_service_record',null,true],
				'/sign' => ['_service_sign','text/plain; charset=us-ascii',true]
			]
		]
	];

	protected static $pack_type = [
		'zip' => 'BackupPC_zipCreate'
	];

	protected static $session;
	protected static $memcached;
	protected static $username = null;
	protected static $backup_id = null;

	protected static function _uniq_id()
	{
		return md5(dechex(time()).file_get_contents('/dev/random',false,null,0,11));
	}

	protected static function _get_ip()
	{
		return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
	}

	protected static function _get_static_ip(string $backup_id)
	{
		if (($ip = dynhosts::static_ip($backup_id)) === null)
			return 'inconnue';
		return $ip;
	}

	protected static function _check_ping(string $ip) : bool
	{
		return @exec(sprintf('ping -c 1 -n -W 1 %s',$ip),$output,$code) && ($code === 0);
	}

	protected static function _check_tcp(string $ip, string $port) : bool
	{
		return @fclose(fsockopen($ip, $port, $error_code, $error_message, 1));
	}

	protected static function _check_ssh_rsync(string $ip, string $backup_id = null) : array
	{
		$report = [
			'ssh' => false,
			'rsync' => false
		];
		$output = [];
		if ($backup_id === null)
			$user = self::$username;
		else
			$user = dynhosts::user($backup_id);
		error_log($backup_id.' '.$user.PHP_EOL,3,'/etc/BackupPC/debug.log');
		if (@exec($com = sprintf('ssh -o StrictHostKeyChecking=no -o ConnectTimeout=1 %s@%s "rsync --version"',$user,$ip),$output,$code) !== false)
		{
			error_log($com.PHP_EOL,3,'/etc/BackupPC/debug.log');
			$report['ssh'] = ($code !== 255);
			if ((count($output) > 0) && preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$output[0],$matches))
				$report['rsync'] = $matches[1];
		}
		return $report;
	}

	protected static function _report(string $ip)
	{
		$accounts = backuppc::list_user_backups(self::$username);
		$report = [
			'accounts' => $accounts,
			'count' => count($accounts),
			'ping' => self::_check_ping($ip),
			'tcp' => $tcp = self::_check_tcp($ip,'22'),
			'ssh' => false,
			'rsync' => false,
			'cert' => (self::$backup_id !== null)
		];
		if ($report['tcp'])
		{
			$data = self::_check_ssh_rsync($ip,self::$backup_id);
			$report['ssh'] = $data['ssh'];
			$report['rsync'] = $data['rsync'];
		}
		return $report;
	}

	protected static function _service_ip()
	{
		header('Content-Type: text/plain');
		echo self::_get_ip();
	}

	protected static function _service_infos()
	{
		phpinfo();
	}

	// liste les machines de l'utilisateur
	protected static function _service_list()
	{
		echo json_encode(backuppc::list_user_backups(self::$username));
	}

	// 
	protected static function _service_status(string $backup_id)
	{
		$backup_id = strtolower($backup_id);
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			HTTP::text_message(403,'non autorisé');
			echo json_encode(['error' => 'non autorisé']);
			return;
		}
		$data = backuppc::get_backup_status($backup_id);
		$current = self::_get_ip();
		$static = dynhosts::static_ip($backup_id);
		$ip = (self::$backup_id === $backup_id)?$current:$static;
		$data['static_ip'] = $static;
		$data['current_ip'] = (self::$backup_id === $backup_id)?$current:'inconnue';
		$data['ping'] = self::_check_ping($ip);
		$data['tcp'] = self::_check_tcp($ip,22);
		$data['quota'] = quota::get(self::$username);
		$data['authorized'] = (int)conf::get('MAX_QUOTA');
		if ($data['ping'] && $data['tcp'])
		{
			$report = self::_check_ssh_rsync($ip,$backup_id);
			$data['ssh'] = $report['ssh'];
			$data['rsync'] = $report['rsync'];
//			$data['contents'] = $report['contents'];
			$data['check'] = $report['ssh'] && ($report['rsync'] !== false);
		}
		else
			$data['check'] = false;
		echo json_encode($data);
	}

	protected static function _service_quota()
	{
		echo json_encode(['quota' => backuppc::quota(self::$username), 'authorized' => 200000000000]);
	}

	protected static function _service_state(string $backup_id)
	{
		$backup_id = strtolower($backup_id);
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			HTTP::text_message(403,'non autorisé');
			return;
		}
		$status = backuppc::get_backup_status($backup_id);
		$status['quota'] = quota::get(self::$username);
		$status['authorized'] = (int)conf::get('MAX_QUOTA');
		echo json_encode($status);
	}

	protected static function _service_list_archives()
	{
		$list = [];
		if (is_readable($dirpath = sprintf('%s/tmp',conf::get('BACKUPPC_TOP_PATH'))))
		{
			$prefix = self::$username.'_';
			$len = strlen($prefix);
			$names = scandir($dirpath);
			foreach ($names as $name)
			{
				$path = $dirpath.'/'.$name;
				if (is_file($path)
					&& (substr($name,-4) === '.zip')
					&& (strncmp($prefix,$name,$len) === 0))
					$list[$name] = ['size' => filesize($path), 'date' => filemtime($path)];
			}
		}
		echo json_encode($list);
	}

	protected static function _verify_name(string $name)
	{
		if (! is_dir($dirpath = sprintf('%s/tmp',conf::get('BACKUPPC_TOP_PATH'))))
			return false;
		$prefix = self::$username.'_';
		$len = strlen($prefix);
		if (strncmp($prefix,$name,$len) !== 0)
			return false;
		if (! is_readable($path = sprintf('%s/%s',$dirpath,$name)))
			return false;
		return $path;
	}

	protected static function _service_download_archive(string $name)
	{
		if (($path = self::_verify_name($name)) === false)
			HTTP::json_message(404,'not found.');
		else
			HTTP::send($path,'no-cache',null);
	}

	protected static function _service_delete_archive(string $name)
	{
		if (($path = self::_verify_name($name)) === false)
			HTTP::json_message(404,'not found.');
		else
			unlink($path);
	}

	protected static function _sort_backups($a,$b) : int
	{
		return (int)$a['name'] - (int)$b['name'];
	}

	protected static function _sort_catalog($a,$b) : int
	{
		if ($a['is_dir'] === $b['is_dir'])
			return strcmp($a['name'],$b['name']);
		return ($a['is_dir'])?-1:1;
	}

	protected static function _service_catalog()
	{
		$dir_path = json_decode(file_get_contents('php://input'),true)['path'];
		if (preg_match('|^([^/]+)$|',$dir_path,$matches))
		{
			$catalog = [];
			$list = backuppc::read_backups($matches[1]);
			foreach ($list as $data)
			{
				$catalog[$dir_path.'/'.$data['num']] = [
					'name' => $data['num'],
					'label' => sprintf('sauvegarde n°%s',$data['num']),
					'size' => $data['size'],
					'date' => (int)$data['endTime'],
					'is_dir' => true
				];
			}
			uasort($catalog,['self','_sort_backups']);
			echo json_encode($catalog);
		}
		elseif (preg_match('|^([^/]+)/([0-9]+)$|',$dir_path,$matches))
		{
			$catalog = [];
			$list = backuppc::read_shares($matches[1],$matches[2]);
			foreach ($list as $name)
			{
				$catalog[$dir_path.'/'.$name] = [
					'name' => $name,
					'label' => urldecode($name),
					'size' => null,
					'date' => null,
					'is_dir' => true
				];
			}
			uasort($catalog,['self','_sort_catalog']);
			echo json_encode($catalog);
		}
		elseif (preg_match('|^([^/]+)/([0-9]+)/([^/]+)(.*)$|',$dir_path,$matches))
		{
			[,$backup_id,$backup_num,$share,$path] = $matches;
			$list = backuppc::list_directory($backup_id,$backup_num,$share,$path);
			$catalog = [];
			foreach ($list as $data)
			{
				$catalog[$dir_path.'/'.$data['name']] = [
					'name' => $data['name'],
					'label' => $data['name'],
					'size' => $data['size'],
					'date' => $data['mtime'],
					'is_dir' => $data['type'] === 5
				];
			}
			uasort($catalog,['self','_sort_catalog']);
			echo json_encode($catalog);
		}
		else
			throw new exception('erreur de syntaxe \'%s\'',$path);
	}

	// signe une certificat à partir d'une requête de signature.
	protected static function _service_sign()
	{
		// récupération du corps de la requête contenant la CSR
		$csr = file_get_contents('php://input');

		// signature et renvoi du certificat.
		echo CA::sign($csr);
	}

	// renvoi la clé publique SSH du compte backuppc du serveur
	protected static function _service_pubkey()
	{
		if (is_readable($_SERVER['HOME'].'/.ssh/id_rsa.pub'))
			echo file_get_contents($_SERVER['HOME'].'/.ssh/id_rsa.pub');
		else
			throw new exception('Impossible de trouver la clé publique du compte backuppc \'%s\'.',$_SERVER['HOME'].'/.ssh/id_rsa.pub');
	}

	// enregistre une machine dans le système de sauvegarde backuppc.
	protected static function _service_record()
	{
		$data = json_decode(file_get_contents('php://input'),true);
		// error_log(print_r($data,true).PHP_EOL,3,'/etc/BackupPC/debug.log');
		$backup_id = backuppc::backup_id(self::$session['username'],$data['hostname']);

		// création du fichier de configuration du compte
		$configuration = new template(sprintf('%s/templates/config-template-%s.php',__DIR__,$data['system']),$data);
		file_put_contents(sprintf('%s/pc/%s.pl',conf::get('BACKUPPC_CONF_PATH'),$backup_id),$configuration);

		// Ajout de la machine à la listes des adresses IP.
		dynhosts::record($backup_id,self::_get_ip(),$data['username']);

		// Mise à jour du fichier des machines de backuppc "hosts"
		backuppc::update(self::$session['username'],$data['hostname']);
	}

	protected static function _service_backuppc()
	{
		if ((self::$backup_id !== null) && backuppc::user_own(self::$username,self::$backup_id))
			dynhosts::update(self::$backup_id,self::_get_ip());
		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
		putenv(sprintf('REMOTE_USER=%s',self::$username));

		if (($ph = proc_open(conf::get('BACKUPPC_CGI_PATH'),[['pipe','r'],['pipe','w']],$pipes)) !== false)
		{
			fwrite($pipes[0],file_get_contents('php://input'));
			fclose($pipes[0]);
			while ((! feof($pipes[1])) && ($line = trim(fgets($pipes[1]))) !== '')
				header($line);
			while (! feof($pipes[1]))
				echo fread($pipes[1],16384);
			proc_close($ph);
		}
		else
			throw new exception('impossible de lancer le CGI \'%s\'',conf::get('BACKUPPC_CGI_PATH'));;
	}

	protected static function _service_install(string $data = null)
	{
		require __DIR__.'/templates/install.php';
	}

	protected static function _service_win10_host()
	{
		$script = new template(__DIR__.'/templates/scripts/win10-host.ps1.php',conf::data());
		header('Content-Type: text/plain');
	}

	protected static function _service_win10_user()
	{
		$script = new template(__DIR__.'/templates/scripts/win10-user.ps1.php',conf::data());
		$script['session_id'] = self::$session->id();
		$script['username'] = self::$username;
		echo $script;
	}

	protected static function _service_linux_user()
	{
		$script = new template(__DIR__.'/templates/scripts/linux-user.sh.php',conf::data());
		$script['session_id'] = self::$session->id();
		$script['username'] = self::$username;
		echo $script;
	}

	protected static function _service_macos_user()
	{
		$script = new template(__DIR__.'/templates/scripts/macos-user.sh.php',conf::data());
		$script['session_id'] = self::$session->id();
		$script['username'] = self::$username;
		echo $script;
	}

	protected static function _service_simple()
	{
		if (self::$username === null)
			throw new exception('aucun utilisateur.');
		require __DIR__.'/templates/simple.php';
	}

	protected static function _service_login()
	{
		if (($identity = json_decode(file_get_contents('php://input'),true)) === null)
		{
			server::forbidden();
			echo 'true';
			return;
		}
		if (($ldap = ldap_connect('ldap://ldap.osug.fr:389')) === false)
			throw new exception('connexion serveur ldap impossible');
		if (($result = ldap_search($ldap,'ou=people,ou=osug-tous,dc=osug,dc=fr',
			sprintf('(&(uid=%s)(objectClass=posixAccount))',strtolower($identity['login'])),['dn'])) === false)
		{
			server::forbidden();
			echo 'true';
			return;
		}
		if (($data = ldap_get_entries($ldap,$result)) === false)
		{
			server::forbidden();
			return;
		}
		ldap_set_option($ldap,LDAP_OPT_PROTOCOL_VERSION,3);
		if (@ldap_bind($ldap,$data[0]['dn'],$identity['password']) === true)
		{
			self::$session->start();
			self::$session['username'] = strtolower($identity['login']);
		}
		else
			server::forbidden();
	}

	protected static function _service_logout()
	{
		self::$session->destroy();
		return 'true';
	}

	public static function response(string $protocol, string $method, string $uri)
	{
		// error_log(sprintf('%s %s %s',$protocol,$method,$uri).PHP_EOL,3,'/etc/BackupPC/debug.log');
		if (strlen($uri) >= conf::get('URI_MAX_LEN'))
		{
			HTTP::html_message(400,'Requête illégale.');
			return;
		}
		$path = (parse_url($uri))['path'];
		$data = null;
		self::$username = null;
		self::$backup_id = (isset($_SERVER['SSL_CLIENT_S_DN_CN']))?strtolower($_SERVER['SSL_CLIENT_S_DN_CN']):null;
		if (preg_match('|^(/[^:]+):(.*)$|',$path,$matches))
		{
			$path = $matches[1];
			$data = $matches[2] ?? null;
		}
		if (isset(self::$services[$protocol][$method][$path]))
		{
			$service = self::$services[$protocol][$method][$path];
			self::$memcached = new \Memcached();
			self::$memcached->addServer('127.0.0.1',11211);
			self::$session = new session(
				new memcached(self::$memcached,7200,'BackupPC_session'),
				new cookie('BackupPC_session',7200,'backup.osug.fr'));
			if ($service[2])
			{
				self::$session->start();
				// error_log(sprintf('username : %s',self::$session['username']).PHP_EOL,3,'/etc/BackupPC/debug.log');
				if (! isset(self::$session['username']))
				{
					require __DIR__.'/templates/login.php';
					return;
				}
				self::$username = self::$session['username'];
			}
			if ($service[1] !== null)
				header('Content-Type: '.$service[1]);
			try
			{
				$method = $service[0];
				// error_log(sprintf('service : %s',$method).PHP_EOL.PHP_EOL,3,'/etc/BackupPC/debug.log');
				self::$method($data);
			}
			catch (exception $e)
			{
				echo $e->getMessage();
			}
		}
		elseif (self::$backup_id === null)
			server::temporary_redirect('/install');
		else
			server::temporary_redirect('/backuppc/simple');
	}
}
