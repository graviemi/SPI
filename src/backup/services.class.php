<?php

namespace backup;

use tools\session,
	tools\session\cookie,
	tools\session\memcached,
	tools\template,
	tools\http\server,
	tools\type,
	tools\shell,
	tools\fs;

class services
{
	/* valeurs:
	 * 0 : string : nom_methode.
	 * 1 : string : type mime.
	 * 2 : bool : authentification nécessaire.
	 * 3 : bool : accès aux non admins.
	 */
	protected static $services = [
		'http' => [],
		'https' => [
			'get' => [
				'/install' => ['_service_install',null,true],	// page html de l'aide à l'installation
				'/script' => ['_service_script','text/plain; charset=us-ascii',true],
				'/ip' => ['_service_ip','text/plain',false],
				'/infos' => ['_service_infos',null,true,false],
				'/pubkey' => ['_service_pubkey','text/plain; charset=us-ascii',false],	// récupération clé ssh publique du compte serveur backuppc
				'/logout' => ['_service_logout','application/json',true],	// deconnexion utilisateur
				'/backuppc/main' => ['_service_backuppc',null,true],		// page de l'interface complète d'origine backuppc
				'/backuppc/simple' => ['_service_simple',null,true],		// page html de l'interface simplifiée
				'/template' => ['_service_template','text/html; charset=utf-8',false,true],
				'/backuppc/list' => ['_service_list','application/json',true],
				'/backuppc/list_archives' => ['_service_list_archives','application/json',true],
				'/backuppc/read_configuration' => ['_service_read_configuration','application/json',true],
				'/backuppc/download' => ['_service_download',null,true],
				'/backuppc/download_archive' => ['_service_download_archive',null,true],
				'/backuppc/delete_archive' => ['_service_delete_archive','application/json',true],
				'/stats' => ['_service_stats','application/json',true,true],
				'/access' => ['_service_access','application/json',true,false],
				'/users' => ['_service_users','application/json',true,false],
				'/users/set-max-quota' => ['_service_set_max_quota','application/json',true,false],
				'/ip-addresses' => ['_service_ip_addresses','application/json',true,false],
				'/ip-addresses/register' => ['_service_register_ip','application/json',true,true],
				'/ip-addresses/remove' => ['_service_remove_ip','application/json',true,false],
				'/backups' => ['_service_backups','application/json',true,false],
				'/backups/add-ip' => ['_service_add_ip','application/json',true,false],
				'/backups/find-hostkey' => ['_service_find_hostkey','application/json',true,false],
				'/backups/find-ip-hostkey' => ['_service_find_ip_hostkey','application/json',true,false],
				'/backups/get' => ['_service_backups_get','application/json',true,false],
				'/backups/ips' => ['_service_add_ip','application/json',true,false],
				'/backups/launch' => ['_service_backup_launch','application/json',true,false],
				'/backups/remove' => ['_service_backups_remove','application/json',true,false]
			],
			'post' => [
				'/backuppc/main' => ['_service_backuppc',null,true]	// envoi d'informations à l'application web d'origine backuppc
			],
			'put' => [
				'/login' => ['_service_login',null,false],	// service d'authentification recevant les identifiant et mot de passe.
				'/backuppc/catalog' => ['_service_catalog','application/json',true],
				'/record' => ['_service_record',null,true],	// enregistrement d'un nouveau compte via script d'installation.
				'/write_configuration' => ['_service_write_configuration','application/json',true],	// écriture de la configuration utilisateur.
				'/backups/save' => ['_service_backups_save','application/json',true,false],	// écriture de la configuration compte par administrateur.
				'/backups/update-hostkey' => ['_service_update_hostkey','application/json',true,false],
				'/backups/record' => ['_service_backups_record',true,false]	// création d'un nouveau compte de sauvegarde par un administrateur.
			]
		]
	];

	protected static $pack_type = [
		'zip' => 'BackupPC_zipCreate'
	];

	protected static $session;
	protected static $username = null;
	protected static $is_admin = false;
	protected static $language = 'en_US';
	protected static $errors = [];

	protected static function _error(string $message, string ...$args)
	{
		_bootstrap::log_error('error: "%s"',vsprintf($message,$args));
		self::$errors[] = vsprintf($message,$args);
	}

	protected static function _answer()
	{
		if (count(self::$errors) > 0)
		{
			server::status(500);
			echo json_encode(self::$errors).PHP_EOL;
			self::$errors = [];
		}
		else
			echo json_encode('ok');
	}

	protected static function _send($data)
	{
		echo json_encode($data).PHP_EOL;
	}

	public static function _message(string $type, string $message, string ...$args)
	{
		self::_send(['name' => $type, 'data' => vsprintf($message,$args)]);
	}

	protected static function _own(string $backup_id) : bool
	{
		if (! backuppc::user_own(self::$username,$backup_id))
		{
			server::json(403,'forbidden.');
			return false;
		}		
		return true;
	}

	protected static function _get_template_path(string $name, string $language = '') : string
	{
		if ($language === '')
			$paths = [
				sprintf('%s/local/%s.php',_bootstrap::$root,$name),
				sprintf('%s/templates/%s.php',__DIR__,$name)
			];
		else
			$paths = [
				sprintf('%s/local/%s.%s.php',_bootstrap::$root,$name,$language),
				sprintf('%s/local/%s.php',_bootstrap::$root,$name),
				sprintf('%s/templates/%s.%s.php',__DIR__,$name,$language),
				sprintf('%s/templates/%s.php',__DIR__,$name)
			];
		foreach ($paths as $path)
		{
			if (is_file($path) && is_readable($path))
				return $path;
		}
		throw new exception('template "%s" was not found',$name);
	}

	// renvoi l'IP de connexion
	protected static function _service_ip()
	{
		header('Content-Type: text/plain');
		echo network::get_ip();
	}

	// renvoi les informations PHP
	protected static function _service_infos()
	{
		phpinfo();
	}

	// renvoi un patron en html
	protected static function _service_template(string $template_name)
	{
		if (! preg_match('|^[\w-]{1,30}$|',$template_name))
			return server::not_found();
		$path = sprintf('%s/templates/%s.php',_bootstrap::$root,preg_replace('|[./]+|','',$template_name));
		if (is_file($path) && is_readable($path))
		{
			$contents = new template($path,[]);
			echo $contents;
		}
		else
			server::not_found();
/*		$configuration = new template(sprintf('%s/templates/config-template-%s.php',__DIR__,$data['system']),$data);
		file_put_contents(sprintf('%s/pc/%s.pl',_bootstrap::get('BACKUPPC_CONF_PATH'),$backup_id),$configuration);*/
	}

	// liste les machines de l'utilisateur
	protected static function _service_list()
	{
		$list = [];
		$hosts_list = backuppc::hosts_list();
		foreach ($hosts_list as $data)
		{
			if (backuppc::user_own(self::$username,$data[1]))
				$list[] = $data[1];
		}
		echo json_encode($list);
	}

	protected static function _service_list_archives()
	{
		$list = [];
		if (is_readable($dirpath = sprintf('%s/tmp',_bootstrap::get('BACKUPPC_TOP_PATH'))))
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

	// vérifie que $name est le nom d'une archive existante.
	protected static function _verify_name(string $name)
	{
		if (! is_dir($dirpath = sprintf('%s/tmp',_bootstrap::get('BACKUPPC_TOP_PATH'))))
			return false;
		$prefix = self::$username.'_';
		$len = strlen($prefix);
		if (strncmp($prefix,$name,$len) !== 0)
			return false;
		if (! is_readable($path = sprintf('%s/%s',$dirpath,$name)))
			return false;
		return $path;
	}

	// télécharge une archive précédemment créée 
	protected static function _service_download_archive(string $name)
	{
		if (($path = self::_verify_name($name)) === false)
			server::json(404,'not found.');
		else
		{
			$size = filesize($path);
			set_time_limit(round($size / _bootstrap::get('MIN_RATE')));
			server::send($path,'no-cache',null);
		}
	}

	// supprime une archive précédemment créée 
	protected static function _service_delete_archive(string $name)
	{
		if (($path = self::_verify_name($name)) === false)
			server::json(404,'not found.');
		else
			unlink($path);
	}

	protected static function _sort_catalog($a,$b) : int
	{
		if ($a['is_dir'] === $b['is_dir'])
			return strcmp($a['name'],$b['name']);
		return ($a['is_dir'])?-1:1;
	}

	protected static function _encode(string $path) : string
	{
		return str_replace('/','%2f',$path);
	}

	protected static function _service_catalog()
	{
		$input = file_get_contents('php://input');
		$dir_path = @json_decode($input,true)['path'];
		$catalog = [];
		if (json_last_error() !== JSON_ERROR_NONE)
			error_log(sprintf('erreur json %s : %s',json_last_error_msg(),$input));
		elseif (! backuppc::user_own(self::$username,$dir_path))
			error_log(sprintf('accès non autorisé %s : %s',self::$username,$dir_path));
		elseif (preg_match('|^([^/]+)$|',$dir_path,$matches))
		{
			$list = backuppc::read_backups($matches[1]);
			foreach ($list as $data)
			{
				$catalog[$dir_path.'/'.$data['num']] = [
					'name' => $data['num'],
					'label' => sprintf('n°%s',$data['num']),
					'size' => (int)$data['size'],
					'date' => (int)$data['endTime'],
					'type' => 5,
					'is_dir' => true
				];
			}
			uasort($catalog,function ($a,$b) {
				return (int)$a['name'] - (int)$b['name'];
			});
		}
		elseif (preg_match('|^([^/]+)/([0-9]+)$|',$dir_path,$matches))
		{
			$list = backuppc::catalog($matches[1],$matches[2]);
			foreach ($list as $data)
			{
				$catalog[$dir_path.'/'.self::_encode($data['name'])] = [
					'name' => self::_encode($data['name']),
					'label' => $data['name'],
					'size' => $data['size'],
					'date' => $data['mtime'],
					'type' => $data['type'],
					'is_dir' => $data['type'] === 5
				];
			}
			uasort($catalog,['self','_sort_catalog']);
		}
		elseif (preg_match('|^([^/]+)/([0-9]+)/(.*)$|',$dir_path,$matches))
		{
			$list = backuppc::catalog($matches[1],$matches[2],$matches[3]);
			foreach ($list as $data)
			{
				$catalog[$dir_path.'/'.$data['name']] = [
					'name' => $data['name'],
					'label' => $data['name'],
					'size' => $data['size'],
					'date' => $data['mtime'],
					'type' => $data['type'],
					'is_dir' => $data['type'] === 5
				];
			}
			uasort($catalog,['self','_sort_catalog']);
		}
		else
			error_log(sprintf('erreur de syntaxe \'%s\'',$dir_path));
		echo json_encode($catalog);
	}

	protected static function _service_download(string $path)
	{
		if (preg_match('|^([^/]+)/(\d+)/([^/]+)/(.*)$|',$path,$matches))
		{
			header(sprintf("Content-Type: %s",type::mime($matches[4])));
			passthru(sprintf('%s/BackupPC_zcat -h %s -n %s -s \'%s\' \'/%s\'',
				_bootstrap::get('BACKUPPC_BIN_PATH'),
				$matches[1],
				$matches[2],
				shell::escape_single_quoted(urldecode($matches[3])),
				shell::escape_single_quoted($matches[4])));
		}
		else
			server::not_found();
	}

	// lit la configuration d'un compte de sauvegarde.
	protected static function _service_read_configuration(string $backup_id)
	{
		if (! self::_own($backup_id)) return;
		try {
			$configuration = new configuration($backup_id);
			echo json_encode([
				'excluded' => implode(PHP_EOL,$configuration['excludes']),
				'saved' => implode(PHP_EOL,$configuration['RsyncShareName'])
			]);
		}
		catch (exception $e) {
			server::message(422,'text/plain','exception : %s',$e->getMessage());
		}
	}

	// enregistre la configuration d'un compte de sauvegarde.
	protected static function _service_write_configuration(string $backup_id)
	{
		if (! self::_own($backup_id)) return;
		try
		{
			$data = json_decode(file_get_contents('php://input'),true,3,JSON_THROW_ON_ERROR);
			$configuration = new configuration($backup_id);
			$configuration['RsyncShareName'] = preg_split('|[\r\n]+|',$data['saved'],-1,PREG_SPLIT_NO_EMPTY);
			$configuration['excludes'] = preg_split('|\s+|',$data['excluded']);
			$configuration->save();
			self::_message('message',lang::uf('config_applied'));
		}
		catch (exception $e)
		{
			server::json(400,$e->getMessage());
		}
	}

	protected static function _service_stats()
	{
		$data = [];
		$lines = file('/proc/meminfo',FILE_IGNORE_NEW_LINES || FILE_SKIP_EMPTY_LINES);
		foreach ($lines as $line)
		{
			if (preg_match('|^([^:]+):\h*(\d+)|',$line,$matches))
				$data[$matches[1]] = $matches[2];
		}
		$lines = file('/proc/loadavg',FILE_IGNORE_NEW_LINES || FILE_SKIP_EMPTY_LINES);
		if (preg_match('|^([\d.]+) ([\d.]+) ([\d.]+)|',$lines[0],$matches))
			$data['LoadAvg'] = array_slice($matches,1);
		echo json_encode($data);
	}

	// renvoie la liste des comptes de sauvegarde
	protected static function _service_backups()
	{
		$status = backuppc::get_status_hosts();
		$db = _bootstrap::new_ro_db();
		$backups = $db->backups();
		$db->close();
		$data = $backups->toArray();
		foreach ($status as $backup_id => $status_data)
		{
			if (! isset($data[$backup_id]))
				continue;
//			foreach ($status_data as $key => $value)
			$data[$backup_id] = array_merge($data[$backup_id],$status_data);
			$data[$backup_id]['status'] = backuppc::status($status_data,$data[$backup_id]['status']);
			try {
				$configuration = new configuration($backup_id);
				$data[$backup_id]['disabled'] = ($configuration['BackupsDisable'] ?? 0) === 1;
			} catch (Exception $e) {
				$data[$backup_id]['disabled'] = false;
			}
		}
		ksort($data);
		echo json_encode($data);
	}

	// supprime un compte de sauvegarde avec tous les fichiers.
	protected static function _service_backups_remove(string $backup_id)
	{
		fs::remove(_bootstrap::get('BACKUPPC_TOP_PATH').'/pc/'.$backup_id);
		backuppc::hosts_remove($backup_id);
		$db = _bootstrap::new_rw_db();
		$db->remove_backup($backup_id);
		$db->remove_orphans($backup_id);
		$db->close();
		$root = _bootstrap::get('BACKUPPC_CONF_PATH').'/pc';
		fs::unlink($root.'/'.$backup_id.'.pl');
		fs::unlink($root.'/'.$backup_id.'.pl.old');
		fs::unlink($root.'/'.$backup_id.'.excludes.txt');
	}

	// renvoi les informations d'un compte de sauvegarde.
	// pour l'interface d'admin
	protected static function _service_backups_get(string $backup_id)
	{
		try {
			$data = [];
			$configuration = new configuration($backup_id);
			$data['ssh_user'] = $configuration['ssh_user'];
			$data['ssh_key'] = $configuration['ssh_key'];
			$data['system'] = $configuration['system'];
			$data['comment'] = $configuration['comment'];
			$data['ips'] = implode(PHP_EOL,$configuration['ips']);
			$data['excluded'] = implode(PHP_EOL,$configuration['excludes']);
			$data['saved'] = implode(PHP_EOL,$configuration['RsyncShareName']);
			$data['rsync_path'] = $configuration['RsyncClientPath'] ?? '';
			$data['BackupsDisable'] = $configuration['BackupsDisable'];
			echo json_encode($data);
		}
		catch (exception $e) {
			server::message(422,'text/plain','exception : %s',$e->getMessage());
		}
	}

	protected static function _service_backups_save(string $backup_id)
	{
		try
		{
			$data = json_decode(file_get_contents('php://input'),true,3,JSON_THROW_ON_ERROR);
			$configuration = new configuration($backup_id);
			$configuration['ssh_user'] = $data['ssh_user'];
			$configuration['ssh_key'] = $data['ssh_key'];
			$configuration['system'] = $data['system'];
			$configuration['comment'] = $data['comment'];
			$configuration['RsyncShareName'] = preg_split('|[\r\n]+|',$data['saved'],-1,PREG_SPLIT_NO_EMPTY);
			$configuration['RsyncClientPath'] = $data['rsync_path'];
			$configuration['BackupsDisable'] = (int)$data['BackupsDisable'];
			$configuration['ips'] = preg_split('|\s+|',$data['ips'],-1,PREG_SPLIT_NO_EMPTY);
			$configuration['excludes'] = preg_split('|\s+|',$data['excluded'],-1,PREG_SPLIT_NO_EMPTY);
			$configuration->save();
		}
		catch (exception $e)
		{
			server::json(400,$e->getMessage());
		}
	}

	// enregistre une machine dans le système de sauvegarde backuppc.
	// par un adminsitrateur
	protected static function _service_backups_record()
	{
//		$mandatory = ['new-account-owner','new-account-hostname','new-account-ssh-user','new-account-ssh-key','new-account-saved-paths'];
		// récupération des données envoyées par le formulaire
		$data = json_decode(file_get_contents('php://input'),true,3,JSON_THROW_ON_ERROR);
		// création de l'identifiant de compte de sauvegarde
		if (empty($data['new-account-owner']) || empty($data['new-account-hostname']))
			throw new exception('error : owner or hostname missing.');
		$backup_id = backuppc::backup_id($data['new-account-owner'],$data['new-account-hostname']);
		$db = _bootstrap::new_ro_db();
		$backups = $db->backups();
		$db->close();
		if (isset($backups[$backup_id]))
			throw new exception('error : backup identifier already exists');
		$configuration = new configuration($backup_id);
		$configuration->create(trim($data['new-account-ssh-user']),trim($data['new-account-ssh-key']),trim($data['new-account-system']));
		$configuration['RsyncShareName'] = preg_split('|[\r\n]+|',$data['new-account-saved-paths'],-1,PREG_SPLIT_NO_EMPTY);
		$configuration['RsyncClientPath'] = $data['new-account-rsync-path'];
		$ips = preg_split('|\s+|',$data['new-account-ips'],-1,PREG_SPLIT_NO_EMPTY);
		if (count($ips) === 0)
			$ips[] = $data['new-account-ip'];
		$configuration['ips'] = $ips;
		$configuration['excludes'] = preg_split('|\s+|',$data['new-account-exclusions'],-1,PREG_SPLIT_NO_EMPTY);
		$configuration->save();
		// Mise à jour du fichier des machines de backuppc "hosts"
		backuppc::hosts_update($data['new-account-owner'],$data['new-account-hostname']);
	}

	// lance une sauvegarde manuelle
	protected static function _service_backup_launch(string $backup_id)
	{
		_bootstrap::mc()->set('IP_'.$backup_id,network::get_ip(),10);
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

	// vérfie les accès réseau à un compte de sauvegarde
	protected static function _service_access(string $backup_id)
	{
		$configuration = new configuration($backup_id);
		$ip = network::resolv2($configuration);
		$version = null;
		echo json_encode([
			'ip' => $ip ?? _('inconnu'),
			'ping' => ($ip !== null) && network::check_ping($ip),
			'tcp22' => $tcp22 = (($ip !== null) && network::check_tcp($ip,22)),
			'ssh' => $tcp22 && (network::check_ssh_rsync($ip,$configuration['ssh_user'],$version,$configuration['RsyncClientPath']  ?? 'rsync',[]) !== 255),
			'rsync' => (preg_match('|^(version [^ ]+)|i',$version,$matches))?$matches[1]:($version ?? _('unknown'))
		]);
	}

	// renvoi la liste des utilisateurs avec leur quota.
	protected static function _service_users()
	{
		$db = _bootstrap::new_ro_db();
		$users = $db->users();
		$db->close();
		$data = $users->toArray();
		ksort($data);
		echo json_encode($data);
	}

	// modifie le quota maximum d'un utilisateur.
	protected static function _service_set_max_quota(string $params)
	{
		$power = ['o' => 0, 'k' => 1, 'm' => 2, 'g' => 3, 't' => 4, 'p' => 5];
		if (preg_match('|^([^,]+),(\d+) *([KMGTP][bo]?)$|i',$params,$matches))
		{
			$quota = (int)$matches[2] * 1024 ** ($power[strtolower($matches[3][0])]);
			$db = _bootstrap::new_rw_db();
			if ($db->update_max_quota($matches[1],$quota))
				self::_message('message',$quota);
			else
				self::_message('error','database update error');
			$db->close();
		}
		else
			self::_message('error','syntax error : "%s"',$params);
	}

	// renvoi la liste des adresses IP connues visités.
	protected static function _service_ip_addresses()
	{
		$db = _bootstrap::new_ro_db();
		$ips = $db->ips();
		$db->close();
		$data = $ips->toArray();
		uasort($data, function($a ,$b) {
			return strcmp($a['backup_id'],$b['backup_id']);
		});
		echo json_encode($data);
	}

	// enregistre une IP.
	protected static function _service_register_ip(string $params)
	{
		list($backup_id,$ip) = explode(',',$params);
		if (! self::_own($backup_id)) return;
		$db = _bootstrap::new_rw_db();
		if (! $db->add_ip($backup_id,$ip))
			return server::json(400,'error registering IP %s',$ip);
		$db->close();
	}

	// supprime une IP.
	protected static function _service_remove_ip(string $params)
	{
		list($backup_id,$ip) = explode(',',$params);
		$db = _bootstrap::new_rw_db();
		if (! $db->remove_ip($backup_id,$ip))
			return server::json(400,'error removing IP %s',$ip);
		$db->close();
	}

	// ajoute une IP.
	protected static function _service_add_ip(string $params)
	{
		list($backup_id,$ip) = explode(',',$params);
		$db = _bootstrap::new_rw_db();
		if (! $db->add_ip($backup_id,$ip))
			return server::json(400,'error adding IP %s',$ip);
		$db->close();
	}

	// recherche une nouvelle clé SSH d'hôte parmis les IPs connues.
	protected static function _service_find_hostkey(string $backup_id)
	{
		$configuration = new configuration($backup_id);
		$ouput = '';
		$data = null;
		foreach ($configuration['ips'] as $ip)
		{
			if (! network::check_ping($ip))
				continue;
			if (($key = network::ssh_key($ip)) !== null)
			{
				if ($data === null)
					$data = ['ip' => $ip, 'key' => $key];
				else
				{
					self::_message('error','Multiple keys found on different IPs. (%s, %s ...)',$data['ip'],$ip);
					return;		
				}
			}
		}
		if ($data === null)
		{
			self::_message('error','No IPs responding. No key found.');
			return;
		}
		self::_send($data);
	}

	protected static function _service_find_ip_hostkey(string $ip)
	{
		if (($key = network::ssh_key($ip)) !== null)
			self::_send(['ip' => $ip, 'key' => $key]);
		else
			self::_message('error','IP not responding. No key found.');
	}

	// recherche une nouvelle clé SSH d'hôte parmis les IPs connues.
	protected static function _service_update_hostkey(string $backup_id)
	{
		$data = json_decode(file_get_contents('php://input'),true,3,JSON_THROW_ON_ERROR);
		$configuration = new configuration($backup_id);
		$configuration['ssh_key'] = $data['key'];
		$configuration->save();
		foreach($configuration['ips'] as $ip)
		{
			@exec($command = sprintf('ssh-keygen -R "%s"',$ip),$output,$error_code);
			if ($error_code !== 0)
			{
				self::_error('"%s" failed',$command);
				self::_error(implode("\n",$output));
			}
		}
		self::_answer();
/*		@exec($command = sprintf('ssh -o StrictHostKeyChecking=accept-new -o ConnectTimeout=10 %s@%s exit',$configuration['ssh_user'],$data['ip']),$output,$error_code);
		_bootstrap::log_error($command);
		_bootstrap::log_error(print_r($output,true));
		if ($error_code !== 0)
			throw new exception('"%s" failed',$command);*/
	}

	// renvoi la clé publique SSH du compte backuppc du serveur
	protected static function _service_pubkey()
	{
		if (is_readable($_SERVER['HOME'].'/.ssh/id_ed25519.pub'))
			echo file_get_contents($_SERVER['HOME'].'/.ssh/id_ed25519.pub');
		elseif (is_readable($_SERVER['HOME'].'/.ssh/id_rsa.pub'))
			echo file_get_contents($_SERVER['HOME'].'/.ssh/id_rsa.pub');
		else
			throw new exception('Impossible de trouver la clé publique du compte backuppc \'%s\'.',$_SERVER['HOME'].'/.ssh/id_rsa.pub');
	}

	// enregistre une machine dans le système de sauvegarde backuppc.
	protected static function _service_record()
	{
		// récupération des données envoyées par le script d'installation
		$data = json_decode(file_get_contents('php://input'),true,3,JSON_THROW_ON_ERROR);
		// création de l'identifiant de compte de sauvegarde
		$backup_id = backuppc::backup_id(self::$session['username'],$data['hostname']);
		// récupération de l'IP courrante
		$ip = network::get_ip();
		// récupération de la clé ssh d'hôte
		if (($ssh_key = network::ssh_key($ip)) === null)
			throw new exception('Can not retreive host key for %s (SSH server down or port 22 closed ?)',$ip);
		// création de la configuration du compte de sauvegarde
		$configuration = new configuration($backup_id);
		$configuration->create(trim($data['ssh_user']),$ssh_key,trim($data['system']));
		$configuration['ips'] = [$ip];
		$configuration['excludes'] = [];
		if (($data['system'] === 'windows') && preg_match('|^([a-z]):((?:\\\\[^\\\\]+)+)$|i',$data['home'] ?? '',$matches))
			$configuration['RsyncShareName'] = [sprintf('/cygdrive/%s%s',strtolower($matches[1]),strtr($matches[2],'\\','/'))];
		else
			$configuration['RsyncShareName'] = $data['shares'] ?? [];
		if (isset($data['rsync']))
			$configuration['RsyncClientPath'] = $data['rsync'];
		$configuration->save();

		// Mise à jour du fichier des machines de backuppc "hosts"
		backuppc::hosts_update(self::$session['username'],$data['hostname']);
	}

	// encapsulation de l'accès à l'interface complète de BackupPC
	protected static function _service_backuppc()
	{
		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
		putenv(sprintf('REMOTE_USER=%s',self::$username));

		set_time_limit(0);
		if (($ph = proc_open(_bootstrap::get('BACKUPPC_CGI_PATH'),[['pipe','r'],['pipe','w']],$pipes)) !== false)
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
			throw new exception('impossible de lancer le CGI \'%s\'',_bootstrap::get('BACKUPPC_CGI_PATH'));;
	}

	protected static function _service_script(string $name)
	{
		if (is_string($name) && preg_match('|^[\w\d.-]{1,30}$|',$name))
		{
//			header('Content-Type: text/plain; charset=utf-8');
			$path = self::_get_template_path('scripts/'.$name,self::$language);
			$script = new template($path,_bootstrap::configuration());
			$script['session_id'] = self::$session->id();
			$script['username'] = self::$username;
			$script['end_message'] = lang::_('installation_complete');
			echo $script;
			return;
		}
		server::json(400,'bad request');
	}

	protected static function _service_install(string $data = null)
	{

		$html = new template(__DIR__.'/templates/install.php',_bootstrap::configuration());
		$html['header'] = self::_get_template_path('install/header',self::$language);
		$html['footer'] = self::_get_template_path('install/footer',self::$language);
		$html['win'] = self::_get_template_path('install/win',self::$language);
		$html['mac'] = self::_get_template_path('install/mac',self::$language);
		$html['lin'] = self::_get_template_path('install/linux',self::$language);
		echo $html;
	}

	// interface simplifiée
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
			server::json(403,'forbidden');
			return;
		}
		if ($identity['login'] === '')
		{
			server::json(403,'forbidden');
			return;
		}
		ldap_set_option(null,LDAP_OPT_X_TLS_REQUIRE_CERT,LDAP_OPT_X_TLS_NEVER);
		if (($ldap = ldap_connect(_bootstrap::get('LDAP_URI'))) === false)
			throw new exception('connexion serveur ldap impossible');
//		ldap_set_option(null,LDAP_OPT_X_TLS_REQUIRE_CERT,LDAP_OPT_X_TLS_NEVER);
		ldap_set_option($ldap,LDAP_OPT_PROTOCOL_VERSION,3);
		ldap_set_option($ldap,LDAP_OPT_REFERRALS,0);
		ldap_set_option(NULL, LDAP_OPT_DEBUG_LEVEL, 7);
		if (! @ldap_start_tls($ldap))
			throw new exception('échec de la connexion tls %s (%d)',ldap_error($ldap),ldap_errno($ldap));
		if (($result = ldap_search($ldap,_bootstrap::get('LDAP_BASE'),
			sprintf(_bootstrap::get('LDAP_REQUEST'),strtolower($identity['login'])),['dn'])) === false)
		{
			server::json(403,'forbidden');
			return;
		}
		$data = ldap_get_entries($ldap,$result);
//		echo json_encode($data).PHP_EOL;
		if ((! is_array($data)) || ($data['count'] !== 1))
		{
			server::json(403,'forbidden');
			return;
		}
		if (@ldap_bind($ldap,$data[0]['dn'],$identity['password']) === true)
		{
			self::$session->start();
			self::$session['username'] = strtolower(trim($identity['login']));
			server::json(200,'success');
		}
		else
			server::json(403,'forbidden');
	}

	// déconnexion
	protected static function _service_logout()
	{
		self::$session->destroy();
		return 'true';
	}

	public static function response(string $protocol, string $verb, string $uri, string $language)
	{
/*		if (strlen($path) >= _bootstrap::get('URI_MAX_LEN'))
		{
			server::message(400,'text/plain; charset=utf-8','Requête illégale.');
			return;
		}*/
		if (($pos = strpos($uri,'?')) !== false)
			$uri = substr($uri,0,$pos);
		$path = $uri;
		$data = null;
		self::$language = $language;
		self::$username = null;
		if (preg_match('|^(/[^:?]+):(.*)$|',$uri,$matches))
		{
			$path = $matches[1];
			$data = urldecode($matches[2] ?? '');
		}
		if (isset(self::$services[$protocol][$verb][$path]))
		{
			$service = self::$services[$protocol][$verb][$path];
			self::$session = new session(
				new memcached(_bootstrap::mc(),7200,'BackupPC_session'),
				new cookie('BackupPC_session',7200,_bootstrap::get('SERVER_NAME')));
			self::$is_admin = false;
			if ($service[2])
			{
				self::$session->start();
				if (! isset(self::$session['username']))
				{
					server::status(403,'forbidden.');
					require __DIR__.'/templates/login.php';
					return;
				}
				self::$username = self::$session['username'];
				self::$is_admin  = (array_search(self::$username,explode(' ',_bootstrap::get('BACKUPPC_ADMINS'))) !== false);
				if (! (self::$is_admin || ($service[3] ?? true)))
				{
					server::json(403,'forbidden.');
					return ;
				}
			}
			if ($service[1] !== null)
				header('Content-Type: '.$service[1]);
			$method = $service[0];
			_bootstrap::log_access('%s - % 15s % 15s % 6s % 4s %s %s %s',date('Y-m-d H:i:s'),network::get_ip(),self::$username ?? 'anonymous',$protocol,$verb,$uri,$language,$method);
			self::$method($data);
		}
		else
			server::temporary_redirect('/backuppc/simple');
	}
}
