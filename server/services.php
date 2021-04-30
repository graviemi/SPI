<?php

/*
 * service du système de sauvegarde des postes utilisateur via backuppc
 * - la connexion backuppc => poste est effectué via ssh (sur Linux comme sur windaube)
     sur le compte de l'utilisateur dont il faut sauvegarder les données
 * - l'authenfication se fait par clés (la clé publique de l'utilisateur backuppc sur le serveur est ajouté sur chaque home directory)
 * - windows 10 : l'ajout des machines est automatique via des scripts powershell et batch sur le poste par un administrateur
     (nécessité de connaître un mot de passe admin pour le poste windows)
 * - un service HTTPS est utilisé pour l'enregistrement des comptes-machines à sauvegarder 
 * - Une authorité de certification (CA-B) est déployé spécifiquement pour ce service
 * - l'accès au service nécessite un certificat client signé par CA-B
 * - un certificat client admin est nécessaire pour le premier enregistrement d'une machine via le service
 * - un nouveau certificat compte-machine est signé par CA-B et renvoyé lors du premier enregistrement à partir d'une CSR produite par le script d'installation sur le poste. Ce certificat sert à ientifier de façon unique la machine cliente de la connexion au service (=> toutes les machines d'un même utilisateur doivent avoir un nom netbios ou autre unique)
 * - le certificat est automatiquement ajouté au "microsoft certificate store" pour edge, chrome... cependant il doit être 
     ajouté manuellement sur firefox (aucune solution trouvée actuellement pour l'ajout via un script. Peut-être via GPO ?).
 * - lors du premier enregistrement l'IP constatée de la machine est considérée comme fixe (l'installation doit se faire sur site avec des machines possédant une adresse IP fixe)
 * - un système de résolution dynamique permet de fournir la bonne adresse à backuppc lorsque la machine n'a pas son adresse fixe habituelle.
 * - l'adresse variable de la machine est mise à jour lors de chaque connexion au site web backuppc. (la sauvegarde à distance des postes doit être manuelle via la connexion au site backuppc : pas de sauvegarde automatique pour les machines qui ne sont pas sur le réseau local) (autre possibilité : mise en place sur les machines d'un script qui se connecte au service lors de l'ouverture de session pour déclarer l'adresse IP de la machine)
 * - l'accès au site backuppc nécessite le login/mdp du compte LDAP de l'utilisateur (login ldap = login pc local ?) 
 * services :
 * - enregistrement d'une nouvelle machine URI:"/record:login_pc(login_ldap)@(pc_name)"  method:POST protocol:https data:"pkpwd=private key password"
 * - vérfification connexion SSH URI:"/verify:" method:GET protocol:https
 * - infos diverses URI:"/infos:"
 * - ping enregistrement volontaire d'une nouvelle IP pour la machine URI:"/ping:nom_utilisateur@nom_pc"
 */

class services
{
	protected static $services = [
		'http' => [
		],
		'https' => [
			'get' => [
				'infos' => 'infos',
				'ping' => 'ping',
				'record' => 'record',
				'pubkey' => 'pubkey',
				'backuppc' => 'backuppc'
			],
			'post' => [
				'backuppc' => 'backuppc'
			],
			'put' => [
				'sign' => 'sign',
				'echo' => 'echo'
			]
		]
	];

	protected static $conf = [];

	public static function configuration(array $conf)
	{
		self::$conf = $conf;
	}

	protected static function _message(string $message, string ...$args)
	{
		if (count($args) > 0)
			$message = vsprintf($message,$args);
		require __DIR__.'/message.php';
	}

	protected static function _not_found(string $message = '', string ...$args)
	{
		header('HTTP/1.1 404 Not found');
		header('Content-Type: text/html; charset=utf-8');
		self::_message($message,...$args);
	}

	protected static function _redirect(string $uri)
	{
		header('HTTP/1.1 301 Moved Permanently');
		header(sprintf('Location: %s',$uri));
	}

	protected static function _forbidden(string $message = '', string ...$args)
	{
		header('HTTP/1.1 403 Forbidden');
		header('Content-Type: text/html; charset=utf-8');
		self::_message($message,...$args);
	}

	protected static function _bad(string $message = '', string ...$args)
	{
		header('HTTP/1.1 400 Bad Request');
		header('Content-Type: text/plain; charset=utf-8');
		vprintf($message,$args);
	}

	protected static function _error(string $message = '', string ...$args)
	{
		header('HTTP/1.1 500 Error');
		header('Content-Type: text/plain; charset=utf-8');
		vprintf($message,$args);
	}

	protected static function _backup_name(string $login, string $host)
	{
		return sprintf('%s_%s',strtolower($login),strtolower($host));
	}

	protected static function _find_in_hosts(string $name)
	{
		if (($fh = fopen(self::$conf['HOSTS_PATH'],'r')) !== false)
		{
			flock($fh,LOCK_SH);
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^\h*([^\s#]+)\h+[01]\h+([^\s]+)|',$line,$matches) && (strcasecmp($matches[1],$name) === 0))
				{
					fclose($fh);
					return $matches[2];
				}
			}
			flock($fh,LOCK_UN);
			fclose($fh);
		}
		return false;
	}

	protected static function _update_hosts(string $login, string $host)
	{
		$found = false;
		$lines = [];
		$name = self::_backup_name($login,$host);
		if (($fh = fopen(self::$conf['HOSTS_PATH'],'c+')) === false)
			throw new Exception(sprintf('impossible d\'ouvrir le fichier hosts de backuppc : \'%s\'',self::$conf['HOSTS_PATH']));
		// block until exclusive lock can be acquired
		flock($fh,LOCK_EX);
		while (($line = fgets($fh)) !== false)
		{
			$line = trim($line);
//			$found = $found || (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches) && ($matches[1] === $name));
			if (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches) && ($matches[1] === $name))
			{
				$lines[] = sprintf('%s	0	%s%s',$name,$login,isset($matches[4])?'	'.$matches[4]:'');
				$found = true;
			}
			else
				$lines[] = $line;
		}
		if (! $found)
			$lines[] = sprintf('%s	0	%s%s',$name,$login,isset($matches[4])?'	'.$matches[4]:'');
		ftruncate($fh,0);
		foreach ($lines as $line)
			fwrite($fh,$line.PHP_EOL);
		flock($fh,LOCK_UN);
		fclose($fh);
/*		if ((($fh = fopen(self::$conf['HOSTS_PATH'],'r')) !== false) && (($tfh = fopen(self::$conf['HOSTS_PATH'].'.tmp','w')) !== false))
		{
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches) && ($matches[1] === $name))
				{
					fprintf($tfh,'%s	0	%s%s%s',$name,$login,isset($matches[4])?'	'.$matches[4]:'',PHP_EOL);
					$found = true;
				}
				else
					fwrite($tfh,$line);
			}
			if (! $found)
				fprintf($tfh,'%s	0	%s%s%s',$name,$login,isset($matches[4])?'	'.$matches[4]:'',PHP_EOL);
			fclose($tfh);
			unlink(self::$conf['HOSTS_PATH']);
			rename(self::$conf['HOSTS_PATH'].'.tmp',self::$conf['HOSTS_PATH']);
			flock($fh,LOCK_UN);
			fclose($fh);
		}*/
	}

	protected static function _update_dynhosts(string $name, string $ip)
	{
		// mise à jour résolution inverse
		if (($dbh = dba_open(self::$conf['DYNHOSTS_PATH'].'.ip.db4','cd','db4')) === false)
			throw new Exception(sprintf('impossible d\'ouvrir la base d\'adress dynamique : \'%s.ip.db4\'',self::$conf['HOSTS_PATH']));
		dba_replace($ip,$name,$dbh);
		if (rand(1,1000) === 1)
			dba_optimize($dbh);
		dba_close($dbh);

		// mise à jour résolution dynamique
		if (($dbh = dba_open(self::$conf['DYNHOSTS_PATH'].'.host.db4','cd','db4')) === false)
			throw new Exception(sprintf('impossible d\'ouvrir la base d\'adress dynamique : \'%s.host.db4\'',self::$conf['HOSTS_PATH']));
		if (($line = dba_fetch($name,$dbh)) !== false)
		{
			$data = unserialize($line);
			if ($data[0] !== $ip)
			{
				$data[1] = $ip;
				$data[2] = time();
				dba_replace($name,serialize($data),$dbh);
			}
		}
		else
			dba_replace($name,serialize([$ip,null,null]),$dbh);
		if (rand(1,1000) === 1)
			dba_optimize($dbh);
		dba_close($dbh);


/*		if ((($fh = fopen(self::$conf['DYNHOSTS_PATH'],'r')) !== false) && (($tfh = fopen(self::$conf['DYNHOSTS_PATH'].'.tmp','w')) !== false))
		{
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^([^\h#][^\h]+)\h+([\d.]+)\h+([\d.]+)\h+([\d]+)|',$line,$matches) && ($matches[1] === $name))
				{
					$found = true;
					if ($matches[2] === $ip)
						fprintf($tfh,'%s %s . 0%s',$name,$ip,PHP_EOL);
					else
						fprintf($tfh,'%s %s %s %d%s',$name,$matches[2],$ip,time(),PHP_EOL);
				}
				else
					fwrite($tfh,$line);
			}
			if (! $found)
				fprintf($tfh,'%s %s . 0%s',$name,$ip,PHP_EOL);
			fclose($tfh);
			fclose($fh);
		}
		unlink(self::$conf['DYNHOSTS_PATH']);
		rename(self::$conf['DYNHOSTS_PATH'].'.tmp',self::$conf['DYNHOSTS_PATH']);*/
	}

	protected static function _sign(string $csr)
	{
		if (($ca_pkey = openssl_pkey_get_private('file://'.self::$conf['CA_KEY_PATH'],self::$conf['CA_KEY_PW'])) === false)
			self::_error('Impossible de lire la clé privée CA. (%s)',openssl_error_string());
		if (($ca_crt = openssl_x509_read('file://'.self::$conf['CA_CRT_PATH'])) === false)
			self::_error('Impossible de lire le certificat CA. (%s)',openssl_error_string());
		if (($crt = openssl_csr_sign($csr,$ca_crt,$ca_pkey,self::$conf['CRT_VALIDITY_DAYS'],['config' => self::$conf['SSL_CNF'], 'digest_alg' => 'sha256'])) === false)
			self::_error('Impossible de signer le certificat. (%s)',openssl_error_string());
		if (openssl_x509_export($crt,$pem))
			return $pem;
		self::_error('Impossible d\'exporter le certificat au format PEM. (%s)',openssl_error_string());
	}

	protected static function _service_infos()
	{
		phpinfo();
	}

	protected static function _service_echo()
	{
		header('Content-Type: text/plain');
		echo file_get_contents('php://input');
	}

	protected static function _service_sign()
	{
		// DN certificat doit être celui de l'admin
		if ($_SERVER['SSL_CLIENT_S_DN'] !== self::$conf['ADMIN_DN'])
		{
			self::_forbidden('Certificat administrateur nécessaire.');
			return;
		}

		// récupération du corps de la requête contenant la CSR
		$csr = file_get_contents('php://input');

		// signature et renvoi du certificat.
		header('Content-Type: text/plain; charset=us-ascii');
		echo self::_sign($csr);
	}

	protected static function _service_pubkey()
	{
		if (is_readable($_SERVER['HOME'].'/.ssh/id_rsa.pub'))
		{
			header('Content-Type: text/plain; charset=us-ascii');
			echo file_get_contents($_SERVER['HOME'].'/.ssh/id_rsa.pub');
		}
		else
			self::_error('Impossible de trouver la clé publique du compte backuppc.');
	}

	protected static function _service_record(string $data)
	{
		// DN certificat doit être celui de l'admin
		if ($_SERVER['SSL_CLIENT_S_DN'] !== self::$conf['ADMIN_DN'])
		{
			self::_forbidden('Certificat administrateur nécessaire.');
			return;
		}

		// Vérifie que l'URI de la requête est bien formé : /record:login_utilisteur@nom_machine
		if (! preg_match('/^(linux|macos|win10)_([\w\d_.]{3,40})@([\w\d_.-]{3,40})$/i',$data,$matches))
		{
			self::_bad('Requête invalide. URI mal formé.');
			return;
		}

		// récupération des valeurs : identifiants de l'utilisateur / nom machine passées dans l'URL
		list(,$system,$login,$host) = $matches;

		// récupération de l'adresse IP de la machine origine de la requête
		$ip = $_SERVER['REMOTE_ADDR'];

		// vérifier si configuration existante
/*		if (($name = self::_find_in_hosts(self::_backup_name($login,$host))) !== false)
		{
			self::_bad('Ce poste est déjà enregistré pour \'%s\'',$name);
			return;
		}*/

		// TODO : vérifier l'existence du login LDAP

		// vérifier la connexion SSH
		$connection = ssh2_connect($ip, 22, ['hostkey'=>'ssh-rsa']);
		if (! ssh2_auth_pubkey_file($connection, $login,$_SERVER['HOME'].'/.ssh/id_rsa.pub',$_SERVER['HOME'].'/.ssh/id_rsa'))
		{
			self::_error('connexion SSH impossible.');
			return;
		}

		// ajout ou mise à jour de la configuration machine sur backuppc.
		if (ob_start())
		{
			require sprintf(self::$conf['PC_TEMPLATE_PATH'],$system);
			file_put_contents(sprintf('%s/%s.pl',self::$conf['BACKUPPC_CONF_PATH'],self::_backup_name($login,$host)),ob_get_clean());
		}

		// Ajout de la machine à la listes des adresses IP.
		self::_update_dynhosts(self::_backup_name($login,$host),$ip,true);

		// Mise à jour du fichier des machines de backuppc "hosts"
		self::_update_hosts($login,$host);
	}

	protected static function _backuppc(string $uri)
	{
//		printf('<pre>%s</pre>%s',print_r($_SERVER,true),PHP_EOL);
//		error_log($_SERVER['SSL_CLIENT_S_DN_CN'].PHP_EOL);
		self::_update_dynhosts(strtolower($_SERVER['SSL_CLIENT_S_DN_CN']),$_SERVER['REMOTE_ADDR']);

//		error_log($uri.PHP_EOL);
		$parts = explode('?',$uri);
		if (substr($parts[0],-1) === '/')
			$path = $parts[0].'index.cgi';
		else
			$path = $parts[0];
//		error_log($path.PHP_EOL);

//		error_log(print_r($_SERVER,true));

		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
//		header('Content-Type: text/plain');
		if (($ph = proc_open(self::$conf['BACKUPPC_CGI_PATH'].$path,[['pipe','r'],['pipe','w']],$pipes)) !== false)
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
	}

	public static function response(string $protocol, string $method, string $uri)
	{
		if (strncmp($uri,'/backuppc/',10) === 0)
			self::_backuppc(substr($uri,9));
		else
		{
			$parts = parse_url($uri);
			if ((strlen($uri) < self::$conf['URI_MAX_LEN']) && preg_match('|^/([^:/]+)(?::(.*))?$|',$parts['path'],$matches))
			{
				$function = $matches[1];
				$data = $matches[2] ?? null;
//				printf('%s : %s : %s'.PHP_EOL,$protocol,$method,$function);
				if ((! isset(self::$services[$protocol][$method])) || (! isset(self::$services[$protocol][$method][$function])) || (! method_exists(__CLASS__,$name = '_service_'.self::$services[$protocol][$method][$function])))
				{
					self::_redirect('/backuppc/');
					return;
				}
				self::$name($data);
			}
			else
			{
				self::_redirect('/backuppc/');
				return;
			}
		}
	}
}

services::configuration(require dirname(__DIR__).'/config.php');
services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim(strtolower(urldecode($_SERVER['REQUEST_URI']))));
