<?php

namespace backup;

use SQLite3,
	SQLite3Result,
	tools\data\map;

class db
{
	const STATUS_OK = 0;
	const STATUS_NOIP = 1;
	const STATUS_QUOTA = 2;

	public static $reasons = [
		self::STATUS_OK => 'Ok',
		self::STATUS_NOIP => 'Reason_not_found',
		self::STATUS_QUOTA => 'Reason_over_quota'
	];

	protected $path;
	protected $flags;
	protected $db = null;

	public function __construct(string $path, int $flags = SQLITE3_OPEN_READONLY)
	{
		$this->path = $path;
		$this->flags = $flags;
	}

	public function __destruct()
	{
		$this->_disconnect();
	}

	protected function _connect()
	{
		if (! is_a($this->db,'SQLite3'))
		{
			$this->db = new SQLite3($this->path,$this->flags);
			$this->db->enableExceptions(true);
			$this->db->exec('PRAGMA foreign_keys = ON');
			$this->db->busyTimeout(15000);
		}
	}

	public function _disconnect()
	{
		if (is_a($this->db,'SQLite3'))
			$this->db->close();
	}

	public function close()
	{
		$this->_disconnect();
	}

	public function exec(string $sql,...$args) : void
	{
		$this->_connect();
		if ($this->db->exec('BEGIN TRANSACTION;'.vsprintf($sql,$args).';COMMIT') === false)
			throw new exception('db error : %s',$this->db->lastErrorMsg());
	}

	public function query(string $sql,...$args) : SQLite3Result
	{
		$this->_connect();
		if (($result = $this->db->query(vsprintf($sql,$args))) === false)
			throw new exception('db error : %s',$this->db->lastErrorMsg());
		return $result;
	}

	protected function _oArray(SQLite3Result $result, string $key) : map
	{
		$array = new map();
		while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false)
			$array[$row[$key]] = $row;
		return $array;
	}

	// retourne tous les utilisateurs possédants un compte de sauvegarde
	public function users() : map
	{
		return $this->_oArray($this->query('SELECT * FROM users'),'user_id');
	}

	public function user(string $user_id) : ?array
	{
		$result = $this->query('SELECT * FROM users WHERE user_id = "%s"',$user_id);
		$row = $result->fetchArray(SQLITE3_ASSOC);
		if ($row === false)
			return null;
		return $row;
	}

	public function remove_user(string $user_id) : void
	{
		$this->exec('DELETE FROM users WHERE user_id = "%s"',$user_id);
	}

	public function remove_orphans() : void
	{
		$this->exec('DELETE FROM users WHERE user_id NOT IN (SELECT user_id FROM backups)');
	}

	// retourne tous les comptes de sauvegardes
	public function backups() : map
	{
		return $this->_oArray($this->query('SELECT * FROM backups'),'backup_id');
	}

	// retourne le compte de sauvegarde identifié par $backup_id
	public function backup(string $backup_id) : ?array
	{
		$result = $this->query('SELECT * FROM backups WHERE backup_id = "%s"',$backup_id);
		$row = $result->fetchArray(SQLITE3_ASSOC);
		if ($row === false)
			return null;
		return $row;
	}

	// retourne les comptes de sauvegarde de l'utilisateur $user_id
	public function user_backups(string $user_id) : map
	{
		return $this->_oArray($this->query('SELECT * FROM backups WHERE user_id = "%s"',$user_id),'backup_id');
	}

	public function create_backup(string $backup_id, string $ssh_user, string $ssh_key, string $system ) : void
	{
		$user_id = backuppc::user_id($backup_id);
		$this->exec('INSERT OR IGNORE INTO users (user_id,max_quota) VALUES ("%s",%d)',$user_id,_bootstrap::get('MAX_QUOTA'));
		$this->exec('REPLACE INTO backups (backup_id,user_id,ssh_key,ssh_user,system) VALUES ("%s","%s","%s","%s","%s")',$backup_id,$user_id,$ssh_key,$ssh_user,$system);
	}

	// met à jour un compte de sauvegarde
	public function update_backup(string $backup_id, string $ssh_user, string $ssh_key, string $system, string $comment, string $name) : void
	{
		if (! preg_match('|^[a-zA-Z0-9_.][a-zA-Z0-9_.-]{0,30}[a-zA-Z0-9_.$-]?$|',$ssh_user))
			throw new exception('unauthorized user name "%s"',$ssh_user);
		if (! preg_match('|^ssh-[0-9a-zA-Z\+\/=]{32,512}$|',$ssh_key))
			throw new exception('unauthorized ssh key "%s"',$ssh_key);
		if (strlen($comment) > 255)
			throw new exception('comment is too long.');
		$this->exec('UPDATE backups SET ssh_key = "%s", ssh_user = "%s", system = "%s", comment = "%s", name = "%s" WHERE backup_id = "%s"',$ssh_key,$ssh_user,$system,$comment,$name,$backup_id);
	}

	// met à jour le statut d'un compte de sauvegarde (exemple pas IP trouvée)
	public function update_backup_status(string $backup_id, int $status) : void
	{
		$this->exec('UPDATE backups SET status = %d WHERE backup_id = "%s"',$status,$backup_id);
	}

	// supprime un compte de sauvegarde
	public function remove_backup(string $backup_id) : void
	{
		$this->exec('DELETE FROM backups WHERE backup_id = "%s"',$backup_id);
	}

	// retourne la liste de toutes les adresses IP
	public function ips() : map
	{
		return $this->_oArray($this->query('SELECT * FROM ips WHERE type = 0'),'ip');
	}

	// retourne la liste des adresses IP associées à un compte de sauvegarde
	public function backup_ips(string $backup_id) : map
	{
		return $this->_oArray($this->query('SELECT * FROM ips WHERE backup_id = "%s" ORDER BY used DESC',$backup_id),'ip');
	}

	public function ip(string $ip) : ?array
	{
		$result = $this->query('SELECT * FROM ips WHERE ip = "%s"',$ip);
		$row = $result->fetchArray(SQLITE3_ASSOC);
		if ($row === false)
			return null;
		return $row;
	}

	// enregistrement d'un nouveau nom et ip
	public function record(string $backup_id, string $user_id, string $ip, string $ssh_key, string $ssh_user) : void
	{
		$this->exec('INSERT OR IGNORE INTO users (user_id,max_quota) VALUES ("%s",%d)',$user_id,_bootstrap::get('MAX_QUOTA'));
		$this->exec('REPLACE INTO backups (backup_id,user_id,ssh_key,ssh_user) VALUES ("%s","%s","%s","%s")',$backup_id,$user_id,$ssh_key,$ssh_user);
		$this->exec('REPLACE INTO ips (ip,type,backup_id) VALUES ("%s",0,"%s")',$ip,$backup_id);
	}

	public function update_ssh_key(string $backup_id, string $ssh_key) : void
	{
		$this->exec('UPDATE backups SET ssh_key = "%s" WHERE backup_id = "%s"',$ssh_key,$backup_id);
	}

	public function update_quota(string $user_id, int $quota) : void
	{
		$this->exec('UPDATE users SET quota = %d WHERE user_id = "%s"',$quota,$user_id);
	}

	public function update_max_quota(string $user_id, int $quota) : void
	{
		$this->exec('UPDATE users SET max_quota = %d WHERE user_id = "%s"',$quota,$user_id);
	}

	public function update_message_time(string $user_id, int $time) : void
	{
		$this->exec('UPDATE users SET message_time = %d WHERE user_id = "%s"',$time,$user_id);
	}

	public function add_ip(string $backup_id, string $ip) : void
	{
		if (! preg_match('|^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$|',$ip))
			throw new exception('IP "%s" syntax error',$ip);
		$this->exec('INSERT OR IGNORE INTO ips (ip,type,backup_id,used) VALUES ("%s",0,"%s",0)',$ip,$backup_id);
	}

	public function remove_ip(string $backup_id, string $ip) : void
	{
		$this->exec('DELETE FROM ips WHERE ip = "%s" AND backup_id = "%s"',$ip,$backup_id);
	}

	public function add_dynamic_ip(string $backup_id, string $ip) : void
	{
		$this->exec('INSERT OR IGNORE INTO ips (ip,type,backup_id,used) VALUES ("%s",1,"%s",0)',$ip,$backup_id);
	}

	public function increment_ip_use(string $ip) : void
	{
		$this->exec('UPDATE ips SET used = used + 1 WHERE ip = "%s"',$ip);
	}

	public function remove_dynamic_ips(string $backup_id) : void
	{
		$this->exec('DELETE FROM ips WHERE backup_id = "%s" AND type = 1',$backup_id);
	}

	public function changes() : int
	{
		if (is_a($this->db,'SQLite3'))
			return $this->db->changes();
		return 0;
	}
}