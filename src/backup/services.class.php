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
				'/test' => ['_service_test','text/plain',true],
				'/install' => ['_service_install',null,true],
				'/install/win10-host' => ['_service_win10_host','text/plain',true],
				'/install/win10-user' => ['_service_win10_user','text/plain',true],
				'/ip' => ['_service_ip','text/plain',false],
				'/infos' => ['_service_infos',null,false],
				'/pubkey' => ['_service_pubkey',null,false],
				'/logout' => ['_service_logout','application/json',true],
				'/backuppc/main' => ['_service_backuppc',null,true],
				'/backuppc/simple' => ['_service_simple',null,true],
//				'/backuppc/ping' => ['_service_ping'],
				'/backuppc/list' => ['_service_list','application/json',true],
				'/backuppc/list_archives' => ['_service_list_archives','application/json',true],
				'/backuppc/download_archive' => ['_service_download_archive',null,true],
				'/backuppc/delete_archive' => ['_service_delete_archive','application/json',true],
				'/backuppc/backup' => ['_service_backup','application/json',true],
				'/backuppc/quota' => ['_service_quota','application/json',true],
				'/backuppc/state' => ['_service_state','application/json',true],
				'/backuppc/status' => ['_service_status','application/json',true]
			],
			'post' => [
				'/backuppc/main' => ['_service_backuppc',null,true]
			],
			'put' => [
				'/login' => ['_service_login',null,false],
				'/backuppc/catalog' => ['_service_catalog','application/json',true],
				'/backuppc/pack' => ['_service_pack','application/json',true],
				'/record' => ['_service_record',null,true],
				'/sign' => ['_service_sign','text/plain',true]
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

	protected static function _check_ssh_rsync(string $ip) : array
	{
		$report = [
			'ssh' => false,
			'rsync' => false
		];
		$output = [];
		if (@exec($com = sprintf('ssh -o ConnectTimeout=1 %s@%s "rsync --version"',self::$username,$ip),$output,$code) !== false)
		{
/*			printf("<h1>%s (%s)</h1>",$com,$code);
			printf("<pre>%s</pre>",print_r($output,true));*/
			$report['ssh'] = ($code !== 255);
			if ((count($output) > 0) && preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$output[0],$matches))
				$report['rsync'] = $matches[1];
		}
/*		if (($connection = @ssh2_connect($ip, 22, ['hostkey'=>'ssh-rsa'])) !== false)
		{
			$report['ssh'] = @ssh2_auth_pubkey_file($connection,self::$username,$_SERVER['HOME'].'/.ssh/id_rsa.pub',$_SERVER['HOME'].'/.ssh/id_rsa');
			if (($stream = @ssh2_exec($connection,'rsync --version')) !== false)
			{
				$contents = stream_get_contents($stream);
				if (($contents !== false)
					&& preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$contents,$matches))
					$report['rsync'] = $matches[1];
				$report['contents'] = $contents;
			}
			ssh2_disconnect($connection);
		}*/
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
			$data = self::_check_ssh_rsync($ip);
			$report['ssh'] = $data['ssh'];
			$report['rsync'] = $data['rsync'];
		}
		return $report;
	}

	protected static function _json()
	{
		header('Content-Type: application/json');
	}

	protected static function _is_admin()
	{
		if ($_SERVER['SSL_CLIENT_S_DN'] !== conf::get('ADMIN_DN'))
			throw new exception('Certificat administrateur nécessaire.');
	}

	protected static function _service_favicon()
	{
		HTTP::send('/home/sysosug/spi/server/http/root/BackupPC/favicon.ico','public',2592000);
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
		if ($data['ping'] && $data['tcp'])
		{
			$report = self::_check_ssh_rsync($ip);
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
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			HTTP::text_message(403,'non autorisé');
			return;
		}
		echo json_encode(backuppc::get_backup_status($backup_id));
	}

	// lance une sauvegarde
	protected static function _service_backup(string $command)
	{
		if (! preg_match('/^([^,]+),(doFull|doIncr)$/',$command,$matches))
			throw new exception('erreur de syntaxe \'%s\'',$command);
		[,$id,$type] = $matches;
/*		if (self::$backup_id === $id)
			dynhosts::update($id,self::_get_ip(),self::$username);*/
		if (self::$backup_id === $id)
		{
			dynhosts::update($id,self::_get_ip(),self::$username);
			$ip = self::_get_ip();
		}
		else
			$ip = dynhosts::static_ip($id);
		exec($com = sprintf('%s/BackupPC_serverMesg backup %s %s %s %s',conf::get('BACKUPPC_BIN_PATH'),$id,$id,self::$username,$type),$output,$code);
		if (($code === 0) && preg_match('|^Got reply: (.*)$|',$output[0],$matches))
			echo json_encode(['id' => $id, 'ip' => dynhosts::ip($id), 'command' => $com, 'reply' => $matches[1]]);
		else
			echo json_encode(['command' => $com, 'output' => $output, 'code' => $code]);
//			HTTP::status(500);
	}

	protected static function _service_pack()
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

	protected static function _service_ping(string $backup_id)
	{
		if (! backuppc::user_own(self::$username,$backup_id))
			return HTTP::json_message(403,'vous n\'êtes pas propriétaire de \'%s\'',$backup_id);
		return HTTP::json_send(200,backuppc::ping($backup_id));
	}

	// signe une certificat à partir d'une requête de signature.
	protected static function _service_sign()
	{
		// récupération du corps de la requête contenant la CSR
		$csr = file_get_contents('php://input');

		// signature et renvoi du certificat.
		header('Content-Type: text/plain; charset=us-ascii');
		echo CA::sign($csr);
	}

	// renvoi la clé publique SSH du compte backuppc du serveur
	protected static function _service_pubkey()
	{
		if (is_readable($_SERVER['HOME'].'/.ssh/id_rsa.pub'))
		{
			header('Content-Type: text/plain; charset=us-ascii');
			echo file_get_contents($_SERVER['HOME'].'/.ssh/id_rsa.pub');
		}
		else
			throw new exception('Impossible de trouver la clé publique du compte backuppc \'%s\'.',$_SERVER['HOME'].'/.ssh/id_rsa.pub');
	}

	// enregistre une machine dans le système de sauvegarde backuppc.
	protected static function _service_record()
	{
		$data = json_decode(file_get_contents('php://input'),true);
		$backup_id = backuppc::backup_id(self::$session['username'],$data['hostname']);

		// création du fichier de configuration du compte
		$configuration = new template(sprintf('%s/templates/config-template-%s.php',__DIR__,$data['system']),['username' => $data['username']]);
		file_put_contents(sprintf('%s/pc/%s.pl',conf::get('BACKUPPC_CONF_PATH'),$backup_id),$configuration);

		// Ajout de la machine à la listes des adresses IP.
		dynhosts::update($backup_id,self::_get_ip());

		// Mise à jour du fichier des machines de backuppc "hosts"
		backuppc::update(self::$session['username'],$data['hostname']);
	}

	protected static function _service_backuppc()
	{
//		header('Content-Type: text/plain');
		if (self::$backup_id !== null)
			dynhosts::update(self::$backup_id,self::_get_ip(),self::$username);
		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
		putenv(sprintf('REMOTE_USER=%s',self::$username));

		if (($ph = proc_open(conf::get('BACKUPPC_CGI_PATH'),[['pipe','r'],['pipe','w']],$pipes)) !== false)
		{
			fwrite($pipes[0],file_get_contents('php://input'));
			fclose($pipes[0]);
/*			while ((! feof($pipes[1])) && ($line = trim(fgets($pipes[1]))) !== '')
				printf('header(%s)'.PHP_EOL,$line);
			while (! feof($pipes[1]))
				echo fread($pipes[1],16384);*/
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
		echo $script;
	}

	protected static function _service_win10_user()
	{
		$script = new template(__DIR__.'/templates/scripts/win10-user.ps1.php',conf::data());
		$script['session_id'] = self::$session->id();
		header('Content-Type: text/plain');
		echo $script;
	}

	protected static function _service_simple()
	{
		if (self::$username === null)
			throw new exception('aucun utilisateur.');
/*		if (self::$backup_id === null)
			throw new exception('aucun identidifiant de sauvegarde.');*/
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
			sprintf('(&(uid=%s)(objectClass=posixAccount))',$identity['login']),['dn'])) === false)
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
			self::$session['username'] = $identity['login'];
		}
		else
			server::forbidden();
	}

	protected static function _service_logout()
	{
		self::$session->destroy();
		return 'true';
	}

	protected static function _service_test()
	{
		print_r($_COOKIE);
	}

	public static function response(string $protocol, string $method, string $uri)
	{
		if (strlen($uri) >= conf::get('URI_MAX_LEN'))
		{
			HTTP::html_message(400,'Requête illégale.');
			return;
		}
		if (! isset(self::$services[$protocol][$method]))
		{
			HTTP::html_message(404,'Page inexistante');
			return;
		}
		$path = (parse_url($uri))['path'];
		$data = null;
/*		self::$username = $_SERVER['AUTHENTICATE_UID'] ?? null;*/
		self::$username = null;
		self::$backup_id = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;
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
