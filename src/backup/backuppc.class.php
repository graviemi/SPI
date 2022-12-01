<?php

namespace backup;

class backuppc
{
	const SIZE_NEW_INDEX = 9;
	const HOST_LINE_REGEX = '|^\h*([^#\s][^\s]*)\h+([01])\h+([^\s]+)(?:\h+([^\s#]+))?\h*(?:#.*)?$|';
	const NUM_INDEX = 0;
	const END_TIME_INDEX = 3;

	const BPC_FTYPE_FILE     = 0;
	const BPC_FTYPE_HARDLINK = 1;
	const BPC_FTYPE_SYMLINK  = 2;
	const BPC_FTYPE_CHARDEV  = 3;
	const BPC_FTYPE_BLOCKDEV = 4;
	const BPC_FTYPE_DIR      = 5;
	const BPC_FTYPE_FIFO     = 6;
	const BPC_FTYPE_SOCKET   = 8;
	const BPC_FTYPE_UNKNOWN  = 9;
	const BPC_FTYPE_DELETED  = 10;

	protected static $backups_keys = [
		'num','type','startTime','endTime','nFiles','size','nFilesExist','sizeExist','nFilesNew','sizeNew','xferErrs',
		'xferBadFile','xferBadShare','tarErrs','compress','sizeExistComp','sizeNewComp','noFill','fillFromNum','mangle',
		'xferMethod','level','charset','version','inodeLast','keep','share2path'
	];

	protected static $file_keys = [
		'full','inode','nlinks','type','perm','uid','gid','size','date','infos'
	];

	protected static $server_messages = [
		'status' => '%s/BackupPC_serverMesg status host\\(%s\\)'
	];
/*
num

    The backup number, an integer that starts at 0 and increments for each successive backup. The corresponding backup is stored in the directory num (eg: if this field is 5, then the backup is stored in __TOPDIR__/pc/$host/5).
type

    Set to "full" or "incr" for full or incremental backup.
startTime

    Start time of the backup in unix seconds.
endTime

    Stop time of the backup in unix seconds.
nFiles

    Number of files backed up (as reported by smbclient, tar, rsync or ftp).
size

    Total file size backed up (as reported by smbclient, tar, rsync or ftp).
nFilesExist

    Number of files that were already in the pool (as determined by BackupPC_dump).
sizeExist

    Total size of files that were already in the pool (as determined by BackupPC_dump).
nFilesNew

    Number of files that were not in the pool (as determined by BackupPC_dump).
sizeNew

    Total size of files that were not in the pool (as determined by BackupPC_dump).
xferErrs

    Number of errors or warnings from smbclient, tar, rsync or ftp.
xferBadFile

    Number of errors from smbclient that were bad file errors (zero otherwise).
xferBadShare

    Number of errors from smbclient that were bad share errors (zero otherwise).
tarErrs

    Number of errors from BackupPC_tarExtract.
compress

    The compression level used on this backup. Zero or empty means no compression.
sizeExistComp

    Total compressed size of files that were already in the pool (as determined by BackupPC_dump).
sizeNewComp

    Total compressed size of files that were not in the pool (as determined by BackupPC_dump).
noFill

    Set if this backup has not been filled - it just includes the deltas from the next backup necessary to reconstruct this backup.
fillFromNum

    If this backup was filled (ie: noFill is 0) then this is the number of the backup that it was filled from
mangle

    Set if this backup has mangled filenames and attributes. Always true for backups in v1.4.0 and above. False for all backups prior to v1.4.0.
xferMethod

    Set to the value of $Conf{XferMethod} when this dump was done.
level

    The level of this dump. A full dump is level 0. Currently incrementals are 1. In V4+ multi-level incrementals are no longer supported, so this is just a 0 or 1.
charset

    The client charset when this backup was made.
version

    The BackupPC version when this backup was made.
inodeLast

    The last inode number used in this backup.
keep

    If set this backup won't be deleted.
share2path

    Saves the value of $Conf{ClientShareName2Path} via Data::Dumper (with some tabs, newlines and % characters replaced with %xx) so that the actual client path for each share can be displayed when browsing.
*/
    protected static $inodes = [];
	protected static $root = null;
	protected static $digests = [];
	protected static $lock_handle = null;

	protected static function _to_fs_path(string $path)
	{
		if ($path === '')
			return '';
		return '/f'.implode('/f',explode('/',$path));
	}

	protected static function _perl_decode(string $string) : array
	{
		return json_decode(str_replace(['=>','undef','*::FH'],[':','null','null'],strtr($string,'()','{}')),true);
	}

	public static function backup_id(string $username, string $hostname) : string
	{
		return sprintf('%s_%s',strtolower($username),strtolower($hostname));
	}

	public static function user_own(string $username, string $backup_id) : bool
	{
		return strncmp($username.'_',$backup_id,strlen($username) + 1) === 0;
	}

	public static function last_user_change(string $username) : int
	{
		if (! is_dir($path = sprintf('%s/pc',_bootstrap::get('BACKUPPC_TOP_PATH'))))
			throw new exception('"%s" n\'est pas un répertoire.',$path);
		$list = scandir($path);
		$max = 0;
		foreach ($list as $name)
		{
			if (($name === '.') || ($name === '..'))
				continue;
			if (is_dir($path.'/'.$name) && self::user_own($username,$name) && is_file($path.'/'.$name.'/backups'))
				$max = max($max,filemtime($path.'/'.$name.'/backups'));
		}
		return $max;
	}

	protected static function _quota(string $path)
	{
		$list = scandir($path);
		foreach ($list as $name)
		{
			if (($name === '.') || ($name === '..'));
			elseif (strncmp($name,'attrib_',7) === 0)
			{
				$dir = new directory(substr($name,7));
				foreach ($dir->catalog() as $entry)
				{
					if (isset($entry['digest']))
						self::$digests[$entry['digest']] = $entry['size'];
				}
			}
			elseif (is_dir($path.'/'.$name))
				self::_quota($path.'/'.$name);
		}
	}

	public static function quota(string $username)
	{
		self::$digests = [];
		$rootdir = _bootstrap::get('BACKUPPC_TOP_PATH').'/pc';
		$list = scandir($rootdir);
		$prefix = $username.'_';
		$len = strlen($prefix);
		foreach ($list as $name)
		{
			if (strncmp($name,$prefix,$len) === 0)
				self::_quota($rootdir.'/'.$name);
		}
		$quota = 0;
		foreach (self::$digests as $digest => $size)
			$quota += $size;
		return $quota;
	}

	public static function read_backups(string $backup_id) : array
	{
		$data = [];
		if (! is_readable($path = sprintf('%s/pc/%s/backups',_bootstrap::get('BACKUPPC_TOP_PATH'),$backup_id)))
			return $data;
		$lines = file($path,FILE_SKIP_EMPTY_LINES || FILE_IGNORE_NEW_LINES);
		foreach ($lines as $line)
		{
			$values = array_combine(self::$backups_keys,array_pad(preg_split('|\s+|',$line,-1,PREG_SPLIT_NO_EMPTY),count(self::$backups_keys),null));
			$data[(int)$values['num']] = $values;
		}
		return $data;
	}

	protected static function _find_hash(string $path)
	{
		if (! is_dir($path))
			return null;
		$list = scandir($path);
		foreach ($list as $name)
		{
			if (strncmp('attrib_',$name,7) === 0)
				return substr($name,7);
		}
		return null;
	}

	protected static function _mtime(string $hash)
	{
		$first_dir = sprintf('%02x',hexdec(substr($hash,0,2)) & 254);
		$last_dir = sprintf('%02x',hexdec(substr($hash,2,2)) & 254);
		if (is_file($path = sprintf('%s/pool/%s/%s/%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$first_dir,$last_dir,$hash)))
			return filemtime($path);
		if (is_file($path = sprintf('%s/cpool/%s/%s/%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$first_dir,$last_dir,$hash)))
			return filemtime($path);
		throw new exception('impossible de trouver le fichier \'%s\'',$path);
	}

	public static function native_catalog(string $backup_id, int $backup_num, string $share, string $path) : array
	{
		$catalog = [];
		if (exec(sprintf('%s/BackupPC_ls -i -h %s -n %d -s %s %s',_bootstrap::get('BACKUPPC_BIN_PATH'),$backup_id,$backup_num,$share,$path),$output,$return) === false)
			throw new exception('cannot execute BackupPC_ls %s/%s/%s%s',$backup_id,$backup_num,$share,$path);
		if ((int)$return !== 0)
			throw new exception('error return code : BackupPC_ls %s/%s/%s%s',$backup_id,$backup_num,$share,$path);
		foreach (array_slice($output,1) as $line)
		{
			echo $line."\n";
/*			if (preg_match('%^ *(\d+)/(\d+) + ([\w-])([a-z-]+) +(\d+)/(\d+) +(\d+) (\d+-\d+-\d+ \d+:\d+:\d+) +(.*)$%',$line,$matches))
			{
				$values = array_combine(self::$file_keys,$matches);
				print_r($values);
				if (($values['type'] === '-')
					&& preg_match('|^(/(?:(?:[^/]+/)*))([^/]+) \(([0-9a-f]+)\)$|',$values['infos'],$matches))
				{
					$values['directory'] = $matches[1];
					$values['name'] = $matches[2];
					$values['digest'] = $matches[3];
				}
				elseif (($values['type'] === 'd')
					&& preg_match('|^(/(?:(?:[^/]+/)*))([^/]+)/$|',$values['infos'],$matches))
				{
					$values['directory'] = $matches[1];
					$values['name'] = $matches[2];
				}
				elseif (($values['type'] === 'l')
					&& preg_match('|^(/(?:(?:[^/]+/)*))([^/]+)@ ->|',$values['infos'],$matches))
				{
					$values['directory'] = $matches[1];
					$values['name'] = $matches[2];
				}

				$catalog[] = $values;
			}*/
		}
	}

	public static function catalog(string $backup_id, int $backup_num, string $path = '') : array
	{
		$catalog = [];
		$deleted = [];
		$backups = self::read_backups($backup_id);
//		print_r($backups);
//		$end = (int)$backups[$backup_num]['endTime'];
//		error_log(sprintf("end:%s\n",date('Y-m-d H:i:s',$end));
		if (! isset($backups[$backup_num]))
			throw new exception('no backup number %s for %s',$backup_num,$backup_id);
		foreach ($backups as $backup)
		{
			$number = (int)$backup['num'];
			if ($number < $backup_num)
				continue;
			$backup_path = sprintf('%s/pc/%s/%d%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$backup_id,$number,self::_to_fs_path($path));
//			printf("\n-------------------------------------------\npath:%s\n",$backup_path);
			if (($hash = self::_find_hash($backup_path)) !== null)
			{
//				printf("hash:%s\n",$hash);
				$dir = new directory($hash);
				foreach ($dir->catalog() as $name => $data)
				{
//					printf("name:%s (%s / %s)\n",$name,date('Y-m-d H:i:s',$data['mtime']),bin2hex($data['digest']));
//					print_r($data);
					if ((int)$data['type'] === self::BPC_FTYPE_DELETED)
					{
//						printf("exclusion : %s\n",$name);
						$deleted[$name] = 0;
					}
					elseif ((! isset($deleted[$name])) && (! isset($catalog[$name])))
					{
//						printf("ajout : %s\n",$name);
						$catalog[$name] = $data;
					}

/*					$mtime = self::_mtime(bin2hex($data['digest']));
					printf("mtime:%s\n",date('Y-m-d H:i:s',$mtime));
					if ((! isset($catalog[$name])) && ($mtime <= $end))
					{
						printf("bon:%s\n",$name);
						$catalog[$name] = $data;
					}*/
				}
			}
/*			else
				throw new exception('cannot find hash value for "%s"',$backup_path);*/
			if ($backup['noFill'] === '0')
				break;
		}

		return $catalog;
	}

	protected static function _list_dir(string $hash)
	{
		$dir = new directory($hash);
		foreach ($dir->catalog() as $entry)
		{
			self::$digests[$entry['digest']] = $entry;
			if ($entry['type'] === 5)
				self::_list_dir($entry['digest']);
		}
	}

	public static function delete(string $backup_id, string $n, string $path) : array
	{
		$data = [];
		$backup_path = sprintf('%s/pc/%s/%d%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$backup_id,$n,$path);
		if (($hash = self::_find_hash($backup_path)) !== null)
			self::_list_dir($hash);
		print_r($digests);
//		return self::$digests;
	}

	// renvoi les informations BackupPC
	public static function get_infos() : array
	{

		exec(sprintf('%s/BackupPC_serverMesg status info',_bootstrap::get('BACKUPPC_BIN_PATH')),$output,$code);
		if (preg_match('|^Got reply: %[^ ]+ = (\([^)]*\));$|',$output[0],$matches))
			return self::_perl_decode($matches[1]);
		else
			return [];
	}

	// renvoi le status d'une sauvegarde
	public static function get_status(string $backup_id)
	{
		$data = [];
		$default = [
			'userReq' => null,
			'CmdQueueOn' => null,
			'reason' => 'Reason_nothing_to_do',
			'aliveCnt' => null,
			'endTime' => '',
			'UserQueueOn' => null,
			'activeJob' => 0,
			'Job' => null,
			'deadCnt' => 0,
			'BgQueueOn' => 0,
			'state' => 'Status_idle',
			'type' => null,
			'lastGoodBackupTime' => null,
			'startTime' => null
		];
		exec(sprintf('%s/BackupPC_serverMesg status host\\(%s\\)',_bootstrap::get('BACKUPPC_BIN_PATH'),$backup_id),$output,$code);
		if (preg_match('|^Got reply: %[^ ]+ = (.*);$|',$output[0],$matches))
		{
			$data = self::_perl_decode($matches[1]);
			if ($data === null)
				$data = ['json_error' => json_last_error_msg()];
		}
		return array_replace($default,$data);
	}

	// renvoi le status d'une sauvegarde
	public static function get_status_hosts()
	{
		$data = [];
		exec(sprintf('%s/BackupPC_serverMesg status hosts',_bootstrap::get('BACKUPPC_BIN_PATH')),$output,$code);
		if (preg_match('|^Got reply: %Status = (.*);$|',$output[0],$matches))
		{
			$data = self::_perl_decode($matches[1]);
			if ($data === null)
				$data = ['json_error' => json_last_error_msg()];
		}
		return $data;
	}

	protected static function hosts_lock(bool $exclusive = false)
	{
		$path = sprintf('%s/LOCK',_bootstrap::get('BACKUPPC_CONF_PATH'));
		if (((self::$lock_handle = fopen($path,'r+')) === false)
			|| (flock(self::$lock_handle,($exclusive)?LOCK_EX:LOCK_SH) === false))
			throw new exception('impossible de vérouiller le fichier %s',$path);
	}

	protected static function hosts_unlock()
	{
		if (is_resource(self::$lock_handle))
			fclose(self::$lock_handle);
		self::$lock_handle = null;
	}

	public static function hosts_list() : array
	{
		$path = sprintf('%s/hosts',_bootstrap::get('BACKUPPC_CONF_PATH'));
		$list = [];
		self::hosts_lock();
		$lines = file($path,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		self::hosts_unlock();
		foreach ($lines as $line)
		{
			if (preg_match(self::HOST_LINE_REGEX,$line,$matches))
				$list[] = $matches;
		}
		return $list;
	}

	// met à jour le fichier hosts de backuppc
	public static function hosts_update(string $login, string $host)
	{
		$found = false;
		$lines = [];
		$backup_id = self::backup_id($login,$host);
		$path = sprintf('%s/hosts',_bootstrap::get('BACKUPPC_CONF_PATH'));
		self::hosts_lock(true);
		$lines = file($path,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		$new = [];
		foreach ($lines as $line)
		{
			if (preg_match(self::HOST_LINE_REGEX,$line,$matches) && ($matches[1] === $backup_id))
			{
				$new[] = sprintf('%-50s 0 %s%s',$backup_id,$login,isset($matches[4])?' '.$matches[4]:'');
				$found = true;
			}
			else
				$new[] = $line;
		}
		if (! $found)
			$new[] = sprintf('%-50s 0 %s',$backup_id,$login);
		file_put_contents($path,implode(PHP_EOL,$new).PHP_EOL);
		self::hosts_unlock();
	}

	public static function hosts_remove(string $backup_id)
	{
		$path = sprintf('%s/hosts',_bootstrap::get('BACKUPPC_CONF_PATH'));
		self::hosts_lock(true);
		$lines = file($path,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		$keep = [];
		foreach ($lines as $line)
		{
			if (preg_match(self::HOST_LINE_REGEX,$line,$matches) && ($matches[1] === $backup_id))
				continue;
			$keep[] = $line;
		}
		file_put_contents($path,implode(PHP_EOL,$keep).PHP_EOL);
		self::hosts_unlock();
	}
}