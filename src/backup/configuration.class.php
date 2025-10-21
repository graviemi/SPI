<?php

namespace backup;

use ArrayAccess;

class configuration implements ArrayAccess
{
	const BASE = 0;
	const FILE = 1;
	const CUSTOM = 2;
	const IP_DELETE = 0;
	const IP_KEEP = 1;
	const IP_ADD = 2;

	protected static $keys = [
		'comment' => [self::BASE,self::BASE,'string','|^[\x20-\x7f]{0,40}$|'],
		'name' => [self::BASE,self::BASE,'string','|^[\d\w _-]{0,40}$|'],
		'ssh_key' => [self::BASE,self::BASE,'string','|^ssh-[\d\w_/+-]+$|'],
		'ssh_user' => [self::BASE,self::CUSTOM,'string',null],
		'system' => [self::BASE,self::BASE,'string','|^[a-zA-Z0-9_]+$|'],
		'BackupsDisable' => [self::FILE,self::FILE,'integer',null],
		'RsyncClientPath' => [self::FILE,self::CUSTOM,'string',null],
		'RsyncShareName' => [self::FILE,self::FILE,'array',null],
		'excludes' => [self::CUSTOM,self::CUSTOM,'array',null],
		'ips' => [self::CUSTOM,self::CUSTOM,'array',null]
	];
	protected string $backup_id;
	protected configurationFile|null $file = null;
	protected array|null $base = null;
	protected array|null $ips = null;
	protected array|null $excludes = null;
	protected db|null $db = null;

	public function __construct(string $backup_id, array $data = [])
	{
		$this->backup_id = $backup_id;
	}

	// Ouvre si nécessaire une connexion en lecture seule à la base sqlite
	// renvoi l'objet db
	protected function _db() : db
	{
		if ($this->db === null)
			$this->db = _bootstrap::new_ro_db();
		return $this->db;
	}

	// Charge la configuration du fichier BackupPC d'origine pour le compte backup_id
	// renvoie l'objet encapsulant
	protected function _file() : configurationFile
	{
		if ($this->file === null)
			$this->file = new configurationFile($this->backup_id);
		return $this->file;
	}

	protected function _load_base()
	{
		if ($this->base === null)
			$this->base = $this->_db()->backup($this->backup_id);
	}

	protected function _load_ips()
	{
		if ($this->ips === null)
		{
			$this->ips = [];
			foreach ($this->_db()->backup_ips($this->backup_id) as $ip => $values)
			 	$this->ips[$ip] = self::IP_KEEP;
		}
	}

	protected function _excludes_path() : string
	{
		return sprintf('%s/pc/%s.excludes.txt',_bootstrap::get('BACKUPPC_CONF_PATH'),$this->backup_id);
	}

	protected function _load_excludes()
	{
		if ($this->excludes === null)
		{
			$path = $this->_excludes_path();
			if (is_file($path))
			{
				if (! is_readable($path))
					throw new exception('Path "%s" is unreadable.',$path);
				$this->excludes = file($path,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			}
			else
				$this->excludes = [];
		}
	}

	protected function _set_ssh_user(string $ssh_user)
	{
		$this->_load_base();
		$this->base['ssh_user'] = trim($ssh_user);
		$this->_file()['RsyncSshArgs'] = [
			'-e',
			sprintf('$sshPath -l %s',trim($ssh_user))
		];
	}

	protected function _set_RsyncClientPath(string $path)
	{
		if ($path === '')
			unset($this->_file()['RsyncClientPath']);
		else
			$this->_file()['RsyncClientPath'] = $path;
	}

	protected function _get_ips() : array
	{
		$this->_load_ips();
		return array_keys($this->ips);
	}

	protected function _set_ips(array $ips)
	{
		$this->_load_ips();
		foreach ($this->ips as $ip => &$status)
			$status = self::IP_DELETE;
		foreach ($ips as $ip)
		{
			if (! preg_match('/^(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)(\.(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)){3}$/',$ip))
				throw new exception('IP address "%s" syntax error',$ip);
			if (isset($this->ips[$ip]))
				$this->ips[$ip] = self::IP_KEEP;
			else
				$this->ips[$ip] = self::IP_ADD;
		}
	}

	protected function _get_excludes() : array
	{
		$this->_load_excludes();
		return $this->excludes;
	}

	protected function _set_excludes(array $excludes)
	{
		$this->excludes = [];
		foreach ($excludes as $path)
			$this->excludes[] = trim($path);
	}

	public function create(string $ssh_user, string $ssh_key, string $system)
	{
		$user_id = backuppc::user_id($this->backup_id);
		$this->file = new configurationFile($this->backup_id,$system);
		$this->file['RsyncSshArgs'] = [
			'-e',
			sprintf('$sshPath -l %s',$ssh_user)
		];
		$db = _bootstrap::new_rw_db();
		if ($db->create_backup($this->backup_id,$ssh_user,$ssh_key,$system) === false)
			throw new exception('échec enregistrement %s',$this->backup_id);
		$db->close();
		$this->_load_base();
		$this->ips = [];
		$this->excludes = [];
	}

	public function save()
	{
		if ($this->file !== null)
		{
			if ($this->file['RsyncClientPath'] === '')
				unset($this->file['RsyncClientPath']);
			$this->file['RsyncArgsExtra'] = ['--exclude-from',sprintf('%s/pc/%s.excludes.txt',_bootstrap::get('BACKUPPC_CONF_PATH'),$this->backup_id)];
			$this->file->write();
		}
		$db = _bootstrap::new_rw_db();
		if ($this->base !== null)
			$db->update_backup($this->backup_id,$this->base['ssh_user'],$this->base['ssh_key'],$this->base['system'] ?? '',$this->base['comment'] ?? '',$this->base['name'] ?? '');
		if ($this->ips !== null)
		{
			foreach ($this->ips as $ip => $status)
			{
				if ($status === self::IP_DELETE)
					$db->remove_ip($this->backup_id,$ip);
				elseif ($status === self::IP_ADD)
					$db->add_ip($this->backup_id,$ip);
			}
		}
		$db->close();
		if ($this->excludes !== null)
			file_put_contents($this->_excludes_path(),implode(PHP_EOL,$this->excludes).PHP_EOL);
	}

	public function offsetExists($key)
	{
		return isset(self::$keys[$key]);
	}

	public function offsetGet($key)
	{
		if (! isset(self::$keys[$key]))
			return null;
		if (self::$keys[$key][0] === self::BASE)
		{
			$this->_load_base();
			return $this->base[$key] ?? null;
		}
		if (self::$keys[$key][0] === self::FILE)
			return $this->_file()[$key] ?? null;
		$method = sprintf('_get_%s',$key);
		if (method_exists($this,$method))
			return $this->$method();
		throw new exception('method \'%s\' does not exists',$method);
	}

	public function offsetSet($key,$value)
	{
		if (! isset(self::$keys[$key]))
			throw new exception('Unexisting key "%s"',$key);
		if (gettype($value) !== self::$keys[$key][2])
			throw new exception('Wrong value "%s" for "%s". Is %s should be %s',$value,$key,gettype($value),self::$keys[$key][2]);
		if ((self::$keys[$key][3] !== null) && (! preg_match(self::$keys[$key][3],$value)))
			throw new exception('Wrong syntax of value "%s" for "%s"',$value,$key);
		if (self::$keys[$key][1] === self::BASE)
		{
			$this->_load_base();
			$this->base[$key] = $value;
		}
		elseif (self::$keys[$key][1] === self::FILE)
			$this->_file()[$key] = $value;
		else
		{
			$method = sprintf('_set_%s',$key);
			if (method_exists($this,$method))
				$this->$method($value);
			else
				throw new exception('method \'%s\' does not exists',$method);
		}
	}

	public function offsetUnset($key)
	{}
}