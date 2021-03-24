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
	const URI_MAX_LEN = 255;
	const BACKUPPC_CONF_PATH = '/etc/backuppc';
	const BACKUPPC_CGI_PATH = '/usr/share/backuppc/cgi-bin';
	const HOSTS_PATH = self::BACKUPPC_CONF_PATH.'/hosts';
	const DYNHOSTS_PATH = self::BACKUPPC_CONF_PATH.'/dynhosts';
	const PC_TEMPLATE_PATH = 'host-config-template.php';
	const ADMIN_DN = 'CN=admin,OU=OSUG,O=UGA,L=Grenoble,ST=France,C=FR';
	const CA_KEY_PATH = '/home/michel/Documents/projects/sauvegarde-poste-individuels/ca.key.pem';
	const CA_CRT_PATH = '/home/michel/Documents/projects/sauvegarde-poste-individuels/ca.crt.pem';
	const SSL_CNF = '/home/michel/Documents/projects/sauvegarde-poste-individuels/server/openssl.cnf';

	protected static $services = [
		'http' => [
		],
		'https' => [
			'get' => [
				'infos' => 'infos',
				'ping' => 'ping',
				'record' => 'record',
				'backuppc' => 'backuppc'
			],
			'post' => [
				'record' => 'record',
				'backuppc' => 'backuppc'
			]
		]
	];

	protected static function _message(string $message, string ...$args)
	{
		if (count($args) > 0)
			$message = vsprintf($message,$args);
		require 'message.php';
	}

	protected static function _not_found(string $message = '', string ...$args)
	{
		header('HTTP/1.1 404 Not found');
		header('Content-Type: text/html; charset=utf-8');
		self::_message($message,...$args);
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
		header('Content-Type: text/html; charset=utf-8');
		self::_message($message,...$args);
	}

	protected static function _backup_name(string $pc_login, string $pc_name)
	{
		return sprintf('%s_%s',strtolower($pc_login),strtolower($pc_name));
	}

	protected static function _find_in_hosts(string $name)
	{
		if (($fh = fopen(self::HOSTS_PATH,'r')) !== false)
		{
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^\h*([^\s#]+)\h+[01]\h+([^\s]+)|',$line,$matches) && (strcasecmp($matches[1],$name) === 0))
				{
					fclose($fh);
					return $matches[2];
				}
			}
			fclose($fh);
		}
		return false;
	}

	protected static function _update_hosts(string $name, string $ldap_login)
	{
		$found = false;
		if ((($fh = fopen(self::HOSTS_PATH,'r')) !== false) && (($tfh = fopen(self::HOSTS_PATH.'.tmp','w')) !== false))
		{
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches) && (strcasecmp($matches[1],$name) === 0))
				{
					fprintf($tfh,'%s	0	%s%s%s',$name,$ldap_login,(strlen($matches[4]) > 0)?'	'.$matches[4]:'',PHP_EOL);
					$found = true;
				}
				else
					fwrite($tfh,$line);
			}
			if (! $found)
				fprintf($tfh,'%s	0	%s%s%s',$name,$ldap_login,isset($matches[4])?'	'.$matches[4]:'',PHP_EOL);
			fclose($tfh);
			fclose($fh);
		}
		unlink(self::HOSTS_PATH);
		rename(self::HOSTS_PATH.'.tmp',self::HOSTS_PATH);
	}

	protected static function _update_dynhosts(string $name, string $ip, bool $initial_recording = false)
	{
		$found = false;
		if (! is_file(self::DYNHOSTS_PATH))
			touch(self::DYNHOSTS_PATH);
		if ((($fh = fopen(self::DYNHOSTS_PATH,'r')) !== false) && (($tfh = fopen(self::DYNHOSTS_PATH.'.tmp','w')) !== false))
		{
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^([^\h#][^\h]+)\h+([\d.]+)\h+([\d.]+)|',$line,$matches) && (strcasecmp($matches[1],$name) === 0))
				{
					$found = true;
					if ($initial_recording)
						fprintf($tfh,'%s %s .%s',$name,$ip,PHP_EOL);
					else
						fprintf($tfh,'%s %s %s%s',$name,$matches[2],$ip,PHP_EOL);
				}
				else
					fwrite($tfh,$line);
			}
			if (! $found)
				fprintf($tfh,'%s %s .%s',$name,$ip,PHP_EOL);
			fclose($tfh);
			fclose($fh);
		}
		unlink(self::DYNHOSTS_PATH);
		rename(self::DYNHOSTS_PATH.'.tmp',self::DYNHOSTS_PATH);
	}

	protected static function _sign(string $csr_path, int $days = 365)
	{
		if (($ca_pkey = openssl_pkey_get_private('file://'.CA_KEY_PATH,CA_KEY_PWD)) === false)
			self::_error('Impossible de lire la clé privée CA. (%s)',openssl_error_string());
		if (($ca_crt = openssl_x509_read('file://ca.crt.pem')) === false)
			self::_error('Impossible de lire le certificat CA. (%s)',openssl_error_string());
		if (($crt = openssl_csr_sign(file_get_contents($csr_path),$ca_crt,$ca_pkey,$days,['config' => SSL_CNF])) === false)
			self::_error('Impossible de signer le certificat. (%s)',openssl_error_string());
		return openssl_x509_export($crt);
	}

	protected static function _service_infos()
	{
		phpinfo();
	}

	protected static function _service_record(string $data)
	{
		// DN certificat doit être celui de l'admin
		if ($_SERVER['SSL_CLIENT_S_DN'] !== self::ADMIN_DN)
		{
			self::_forbidden('certificat administrateur nécessaire.');
			return;
		}
		// Vérifie que l'URI de la requête est bien formé : /record:login_utilisteur(login_ldap_utilisateur)@nom_machine
		if (! preg_match('|^:([\w\d_.]{3,40})\(([\w\d_.]{0,40})\)@([\w\d_.-]{3,40})$|i',$data,$matches))
		{
			self::_bad('Requête invalide.');
			return;
		}
		// récupération des valeurs
		list(,$pc_login,$ldap_login,$pc_name) = $matches;
		// récupération de l'adresse IP de la machine origine de la requête
		$pc_ip = $_SERVER['REMOTE_ADDR'];
		// si le login ldap est vide, on considère que le login PC et LDAP sont identiques.
		if (strlen($ldap_login) === 0)
			$ldap_login = $pc_login;
		// vérifier si configuration existante
		if (($name = self::_find_in_hosts(self::_backup_name($pc_login,$pc_name))) !== false)
		{
			self::_bad('Ce poste est déjà enregistré pour \'%s\'',$name);
			return;
		}
		// TODO : vérifier l'existence du login LDAP

		// ajout ou lise à jour de la configuration machine sur backuppc.
		if (ob_start())
		{
			require self::PC_TEMPLATE_PATH;
			file_put_contents(sprintf('%s/%s.pl',self::BACKUPPC_CONF_PATH,self::_backup_name($pc_login,$pc_name)),ob_get_clean());
		}

		// Ajout de la machine à la listes des adresses IP.
		self::_update_dynhosts(self::_backup_name($pc_login,$pc_name),$pc_ip,true);
		// Mise à jour du fichier des machines de backuppc "hosts"
		self::_update_hosts(self::_backup_name($pc_login,$pc_name),$ldap_login);
	}

	protected static function _service_backuppc(string $uri)
	{
//		printf('<pre>%s</pre>%s',print_r($_SERVER,true),PHP_EOL);
		$parts = explode('?',$uri);
		if (substr($parts[0],-1) === '/')
			$path = $parts[0].'index.cgi';
		else
			$path = $parts[0];
		foreach ($_SERVER as $key => $value)
			putenv(sprintf('%s=%s',$key,$value));
		if (($ph = popen(self::BACKUPPC_CGI_PATH.$path,'r')) !== false)
		{
			while ((! feof($ph)) && ($line = fgets($ph)) !== "\r\n")
				header(substr($line,0,-2));
			while (! feof($ph))
				echo fread($ph,16384);
			pclose($ph);
		}
	}

	public static function response(string $protocol, string $method, string $uri)
	{
		if ((strlen($uri) < self::URI_MAX_LEN) && preg_match('|^/([^:/]+)(?:([:/].*))?$|',$uri,$matches))
		{
			$function = $matches[1];
			$data = $matches[2] ?? null;
//			printf('%s : %s : %s'.PHP_EOL,$protocol,$method,$function);
			if ((! isset(self::$services[$protocol][$method])) || (! isset(self::$services[$protocol][$method][$function])) || (! method_exists(__CLASS__,$name = '_service_'.self::$services[$protocol][$method][$function])))
			{
				self::_not_found('Aucun service de ce nom.');
				return;
			}
			self::$name($data);
		}
		else
		{
			self::_not_found('Aucune page trouvée.');
			return;
		}
	}
}

services::response(isset($_SERVER['HTTPS'])?'https':'http',strtolower($_SERVER['REQUEST_METHOD']),trim(strtolower(urldecode($_SERVER['REQUEST_URI']))));

/*function forbidden(string $message)
{
	header('HTTP/1.1 403 Forbidden');
	header('Content-Type: text/plain; charset=utf-8');
	printf('<html><body><h1>%s</h1></body></html>',$message);
	exit(0);
}


function update_hosts(string $name, string $ip)
{
	$found = false;
	if ((($fh = fopen(WINHOSTS_PATH,'r')) !== false) && (($tfh = fopen(WINHOSTS_PATH.'.tmp','w')) !== false))
	{
		while (! feof($fh))
		{
			$line = fgets($fh);
			if (preg_match('|^([^\h]+)\h*([\d.]+)|',$line,$matches) && (strcasecmp($matches[1],$name) === 0))
			{
				$found = true;
				fwrite($tfh,sprintf('%s %s%s',$name,$ip,PHP_EOL));
			}
			else
				fwrite($tfh,$line);
		}
		if (! $found)
			fwrite($tfh,sprintf('%s %s%s',$name,$ip,PHP_EOL));
		fclose($tfh);
		fclose($fh);
	}
	unlink(WINHOSTS_PATH);
	rename(WINHOSTS_PATH.'.tmp',WINHOSTS_PATH);
}

$uri = urldecode($_SERVER['REQUEST_URI']);
if (preg_match('|^/record:([\w\d_.]{3,40})\(([\w\d_.]{0,40})\)@([\w\d_.-]{3,40})$|i',$uri,$matches))
{
	if ($_SERVER['SSL_CLIENT_S_DN'] !== ADMIN_DN)
		forbidden('certificat administrateur nécessaire.');
	list(,$pc_login,$ldap_login,$pc_name) = $matches;
	$pc_ip = $_SERVER['REMOTE_ADDR'];
	// add or update host configuration
	$config = sprintf('$Conf{RsyncClientCmd} = \'$sshPath -q -x -l %s $hostIP $rsyncPath $argList+\';',$pc_login);
	$config .= PHP_EOL.sprintf('$Conf{RsyncClientRestoreCmd} = \'$sshPath -q -x -l %s $hostIP $rsyncPath $argList+\';',$pc_login);
	$config .= PHP_EOL.sprintf('$Conf{RsyncShareName} = [\'/cygdrive/c/Users/%s/Documents\',\'/cygdrive/c/Users/%s/Desktop\'];',$pc_login,$pc_login);
	$config .= PHP_EOL;
	file_put_contents(sprintf('%s/%s.pl',BACKUPPC_CONF_PATH,$pc_name),$config);
	update_hosts($pc_name,$pc_ip);
// 	update hosts file
	$lines = file(HOSTS_PATH,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	$new = []; $added = false;
	foreach ($lines as $line)
	{
		if (preg_match('|^\h*([^#\h][^\h]*)\h+([0-1])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches))
		{
			printf('<pre>%s</pre>',print_r($matches));
			if ($matches[1] === $pc_ip)
			{
				$new[] = sprintf('%s	0	%s%s',$pc_ip,$ldap_login,(strlen($matches[4]) > 0)?'	'.$matches[4]:'');
				$added = true;
			}
			else
				$new[] = $line;
		}
		else
			$new[] = $line;
	}
	if (! $added)	
		$new[] = sprintf('%s	0	%s',$pc_ip,$ldap_login);
//	printf('<pre>%s</pre>',implode(PHP_EOL,$new));
	file_put_contents(HOSTS_PATH,implode(PHP_EOL,$new).PHP_EOL);
}
elseif (preg_match('|^/ping:([\w\d_.-]{3,40})$|i',$uri,$matches))
	update_hosts($matches[1],$_SERVER['REMOTE_ADDR']);
elseif (preg_match('|^/info:$|i',$uri))
	phpinfo();
elseif (strncasecmp($uri,'/backuppc/',10) === 0)
{
//	printf('<pre>%s</pre>%s',print_r($_SERVER,true),PHP_EOL);
	$parts = explode('?',substr($uri,9));
	if (substr($parts[0],-1) === '/')
		$path = $parts[0].'index.cgi';
	else
		$path = $parts[0];
	foreach ($_SERVER as $key => $value)
		putenv(sprintf('%s=%s',$key,$value));
	if (($ph = popen('/usr/share/backuppc/cgi-bin'.$path,'r')) !== false)
	{
		while ((! feof($ph)) && ($line = fgets($ph)) !== "\r\n")
			header(substr($line,0,-2));
		while (! feof($ph))
			echo fread($ph,16384);
		pclose($ph);
	}
}*/
