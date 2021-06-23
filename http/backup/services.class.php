<?php

namespace backup;

use tools\session,
	tools\session\cookie,
	tools\session\memcached,
	tools\template;

class services
{
	protected static $services = [
		'http' => [],
		'https' => [
			'get' => [
				'/login' => ['_service_login'],
				'/install/main' => ['_service_install'],
				'/install/win10-host' => ['_service_win10_host'],
				'/ip' => ['_service_ip'],
				'/infos' => ['_service_infos'],
				'/record' => ['_is_admin','_service_record'],
				'/pubkey' => ['_is_admin','_service_pubkey'],
				'/backuppc/main' => ['_service_backuppc'],
				'/backuppc/simple' => ['_service_simple'],
				'/backuppc/ping' => ['_service_ping'],
				'/backuppc/list' => ['_json','_service_list'],
				'/backuppc/list_archives' => ['_json','_service_list_archives'],
				'/backuppc/download_archive' => ['_service_download_archive'],
				'/backuppc/delete_archive' => ['_service_delete_archive'],
				'/backuppc/backup' => ['_json','_service_backup'],
				'/backuppc/quota' => ['_json','_service_quota'],
				'/backuppc/state' => ['_json','_service_state'],
				'/backuppc/status' => ['_json','_service_status']
			],
			'post' => [
				'/login' => ['_service_login_post'],
				'/backuppc/main' => ['_service_backuppc']
			],
			'put' => [
				'/backuppc/catalog' => ['_json','_service_catalog'],
				'/backuppc/pack' => ['_json','_service_pack'],
				'/sign' => ['_is_admin','_service_sign']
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

	protected static function _installation_report()
	{
		$ip = self::_get_ip();
		$accounts = backuppc::list_user_backups(self::$username);
		$report = [
			'ip' => $ip,
			'accounts' => $accounts,
			'count' => count($accounts),
			'ping' => false,
			'tcp' => false,
			'ssh' => false,
			'rsync' => false,
			'cert' => (self::$backup_id !== null)
		];
		$report['ping'] = @exec(sprintf('ping -c 1 -n -W 1 %s',$ip),$output,$code) && ($code === 0);
		// vérifie la connexion TCP à un port
		if ($report['tcp'] = (($socket = fsockopen($ip, $port, $error_code, $error_message, 1)) !== false))
			fclose($socket);
		// vérifie la connexion SSH
		if (($connection = @ssh2_connect($ip, 22, ['hostkey'=>'ssh-rsa'])) !== false)
		{
			$report['ssh'] = @ssh2_auth_pubkey_file($connection,self::$username,$_SERVER['HOME'].'/.ssh/id_rsa.pub',$_SERVER['HOME'].'/.ssh/id_rsa');
			if (($stream = @ssh2_exec($connection,'rsync --version')) !== false)
			{
				if ((($contents = stream_get_contents($stream,8192,PHP_EOL)) !== false)
					&& preg_match('|^rsync\h+(version\h+[^\n\r]+)|',$contents,$matches))
					$report['rsync'] = $matches[1];
			}
			ssh2_disconnect($connection);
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
			return;
		}
		$data = backuppc::get_backup_status($backup_id);
		$data['static_ip'] = dynhosts::static_ip($backup_id);
		$data['current_ip'] = (self::$backup_id === $backup_id)?self::_get_ip():'inconnue';
		$ip = (self::$backup_id === $backup_id)?$data['current_ip']:$data['static_ip'];
		$data['check_ping'] = $ping = self::_check_ping($ip);
		$data['check_ssh'] = $ping && self::_check_connect($ip,22) && self::_check_ssh($ip,self::$username);
		$counts = backuppc::count_user_backups(self::$username);
		$data['size'] = $counts['size'];
		$data['real'] = $counts['real'];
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
		if (is_readable($dirpath = sprintf('%s/jobs',conf::get('HTTP_ROOT'))))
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
					$list[substr($name,$len,-4)] = ['size' => filesize($path), 'date' => filemtime($path)];
			}
		}
		echo json_encode($list);
	}

	protected static function _service_download_archive(string $id)
	{
		if (! is_dir($dirpath = sprintf('%s/jobs',conf::get('HTTP_ROOT'))))
		{
			HTTP::json_message(403,'non trouvé.');
			return;
		}
		if (! is_readable($path = sprintf('%s/%s_%s.zip',$dirpath,self::$username,$id)))
		{
			HTTP::json_message(403,'non trouvé.');
			return;
		}
		HTTP::send($path,'no-cache',null);
	}

	protected static function _service_delete_archive(string $id)
	{
		if (! is_dir($dirpath = sprintf('%s/jobs',conf::get('HTTP_ROOT'))))
		{
			HTTP::json_message(403,'non trouvé.');
			return;
		}
		if (! is_readable($path = sprintf('%s/%s_%s.zip',$dirpath,self::$username,$id)))
		{
			HTTP::json_message(403,'non trouvé.');
			return;
		}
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
	protected static function _service_record(string $data)
	{
		// Vérifie que l'URI de la requête est bien formé : /record:login_utilisteur@nom_machine
		if (! preg_match('/^(linux|macos|win10)_([\w\d_.]{3,40})@([\w\d_.-]{3,40})$/i',$data,$matches))
		{
			HTTP::text_message(400,'Requête invalide. URI mal formé \'%s\'.',$data);
			return;
		}

		// récupération des valeurs : identifiants de l'utilisateur / nom machine passées dans l'URL
		[,$system,$login,$host] = $matches;

		// récupération de l'adresse IP de la machine origine de la requête
		$ip = self::_get_ip();

		// vérifier si configuration existante
/*		if (($name = self::_find_in_hosts(backuppc::backup_id($login,$host))) !== false)
		{
			self::_bad('Ce poste est déjà enregistré pour \'%s\'',$name);
			return;
		}*/

		// TODO : vérifier l'existence du login LDAP

		// vérifier la connexion SSH
		$connection = ssh2_connect($ip, 22, ['hostkey'=>'ssh-rsa']);
		if (! ssh2_auth_pubkey_file($connection, $login,$_SERVER['HOME'].'/.ssh/id_rsa.pub',$_SERVER['HOME'].'/.ssh/id_rsa'))
		{
			HTTP::text_message(500,'connexion SSH impossible.');
			return;
		}
		ssh2_disconnect($connection);

		// ajout ou mise à jour de la configuration machine sur backuppc.
		if (ob_start())
		{
			require sprintf('%s/templates/config-template-%s.php',__DIR__,$system);
			file_put_contents(sprintf('%s/pc/%s.pl',conf::get('BACKUPPC_CONF_PATH'),backuppc::backup_id($login,$host)),ob_get_clean());
		}

		// Ajout de la machine à la listes des adresses IP.
		dynhosts::update(backuppc::backup_id($login,$host),$ip);

		// Mise à jour du fichier des machines de backuppc "hosts"
		backuppc::update($login,$host);
	}

	protected static function _service_backuppc()
	{
		if (self::$backup_id !== null)
			dynhosts::update(self::$backup_id,self::_get_ip(),self::$username);
		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
//		header('Content-Type: text/plain');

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
		$id = self::_uniq_id();
		self::$memcached->set('ticket_'.$id,self::$username,600);
		$script = new template(__DIR__.'/templates/scripts/win10-user.ps1.php',conf::data());
		$script['ticket'] = $id;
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
		require __DIR__.'/templates/login.php';
	}

	protected static function _service_login_post()
	{
		header('Content-Type: text/plain');
		print_r($_POST);
		if ((! isset($_POST['login'])) || (! isset($_POST['password'])))
			return;
		$ldap = ldap_connect('ldap.osug.fr');
		if (($result = ldap_search($ldap,'ou=people,ou=osug-tous,dc=osug,dc=fr',
			sprintf('(&(uid=%s)(objectClass=posixAccount))',$_POST['login']),['dn'])) === false)
			return;
		if (($data = ldap_get_entries($ldap,$result)) === false)
			return;
		if (ldap_bind($ldap,$data[0]['dn'],$_POST['password']) === true)
			self::$session['username'] = $_POST['login'];
		else
			echo "mauvais login ou mot de passe";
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
		self::$memcached = new \Memcached();
		self::$memcached->addServer('127.0.0.1',11211);
/*		self::$session = new session(
			new memcached($mc,7200,'BackupPC_session'),
			new cookie('BackupPC_session',7200,'backup.osug.fr'));
		self::$session->start();*/
		$path = (parse_url($uri))['path'];
		$data = null;
		self::$username = $_SERVER['AUTHENTICATE_UID'] ?? null;
		self::$backup_id = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;
/*		if (! isset(self::$session['username']))
		{
			require __DIR__.'/templates/login.php';
			return;
		}*/
		if (preg_match('|^(/[^:]+):(.*)$|',$path,$matches))
		{
			$path = $matches[1];
			$data = $matches[2] ?? null;
		}
		if (isset(self::$services[$protocol][$method][$path]))
		{
			try
			{
				foreach (self::$services[$protocol][$method][$path] as $method)
					self::$method($data);	
			}
			catch (exception $e)
			{
				echo $e->getMessage();
			}
		}
		else
			HTTP::permanentRedirect('/backuppc/simple');
	}
}
