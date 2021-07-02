<?php

namespace backup;

class backuppc
{
	const SIZE_NEW_INDEX = 9;

	protected static $backups_keys = [
		'num','type','startTime','endTime','nFiles','size','nFilesExist','sizeExist','nFilesNew','sizeNew','xferErrs',
		'xferBadFile','xferBadShare','tarErrs','compress','sizeExistComp','sizeNewComp','noFill','fillFromNum','mangle',
		'xferMethod','level','charset','version','inodeLast','keep','share2path'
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

	protected static function _get_share_names(string $backup_id)
	{
		$path = sprintf('%s/%s.pl',self::_get('BACKUPPC_CONF_PATH'),$backup_id);
		if (! is_readable($path))
			throw new exception('impossible d\'accéder au fichier \'%s\'',$path);
		$lines = file($path,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
/* 		foreach ($lines as $line)
		{
			if (preg_match('/\$Conf\{RsyncShareName\}\h*=\h*\[(\'[^\']+\'(?:,\'[^\']+\'))\];/',$line,$matches))
		}*/
	}

	protected static function _to_fs_path(string $path)
	{
		return implode('/f',explode('/',$path));
	}

	public static function backup_id(string $username, string $hostname) : string
	{
		return sprintf('%s_%s',strtolower($username),strtolower($hostname));
	}

	public static function user_own(string $username, string $backup_id) : bool
	{
		return strncmp($username.'_',$backup_id,strlen($username) + 1) === 0;
	}

	public static function ping(string $backup_id, int $timeout = 3)
	{
		if (($ip = dynhosts::ip($backup_id)) === null)
			return -1;
		if (($socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP)) === false)
			throw new exception('ping : échec de création de la socket.');
		if (socket_set_nonblock($socket) === false)
			throw new exception('ping : mode non bloquant impossible pour la socket.');
		$time = time();
		while (! @socket_connect($socket, $ip, 22))
		{
			$code = socket_last_error($socket);
			if (($code !== 115) && ($code !== 114))
				return $code;
			if ((time() - $time) >= $timeout)
			{
				socket_close($socket);
				return -2;
			}
			sleep(1);
		}
		socket_close($socket);
		return 0;
	}

	protected static function _fs_size(string $path) : int
	{
		if (is_dir($path))
		{
			$size = 0;
			$list = scandir($path);
			foreach ($list as $name)
			{
				if (($name === '.') || ($name === '..'))
					continue;
				$size += self::_fs_size($path.'/'.$name);
			}
			return $size;
		}
		if (is_file($path))
			$stat = stat($path);
		elseif (is_link($path))
			$stat = lstat($path);
		if (isset(self::$inodes[$stat['ino']]))
			return 0;
		self::$inodes[$stat['ino']] = 0;
		return $stat['size'];
	}

	protected static function _read_backups(string $backup_id) : array
	{

	}

	public static function count_user_backups(string $username) : array
	{
		$data = ['count' => 0, 'size' => 0,'real' => 0];
		if (! is_dir($path = sprintf('%s/pc',conf::get('BACKUPPC_TOP_PATH'))))
			return $data;
		self::$inodes = [];
		$list = scandir($path);
		foreach ($list as $name)
		{
			$data['list'][] = $name;
			if (($name === '.') || ($name === '..'))
				continue;
			if (is_dir($path.'/'.$name) && self::user_own($username,$name))
			{
				$data['count']++;
				$lines = file($path.'/'.$name.'/backups',FILE_SKIP_EMPTY_LINES || FILE_IGNORE_NEW_LINES);
				foreach ($lines as $line)
				{
					$values = preg_split('|\s+|',$line,-1,PREG_SPLIT_NO_EMPTY);
					$data['size'] += $values[self::SIZE_NEW_INDEX];
				}
				$data['real'] += self::_fs_size($path.'/'.$name);
			}
		}
		return $data;
	}

	public static function read_backups(string $backup_id) : array
	{
		$data = [];
		if (! is_readable($path = sprintf('%s/pc/%s/backups',conf::get('BACKUPPC_TOP_PATH'),$backup_id)))
			return $data;
		$lines = file($path,FILE_SKIP_EMPTY_LINES || FILE_IGNORE_NEW_LINES);
		foreach ($lines as $line)
		{
			$values = array_combine(self::$backups_keys,array_pad(preg_split('|\s+|',$line,-1,PREG_SPLIT_NO_EMPTY),count(self::$backups_keys),null));
			$data[] = $values;
		}
		return $data;
	}

	public static function read_shares(string $backup_id, string $backup_num) : array
	{
		$data = [];
		if (! is_readable($path = sprintf('%s/pc/%s/%s',conf::get('BACKUPPC_TOP_PATH'),$backup_id,$backup_num)))
			return $data;
		$list = scandir($path);
		foreach ($list as $name)
		{
			if ($name[0] === 'f')
				$data[] = substr($name,1);
		}
		return $data;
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
		$rootdir = conf::get('BACKUPPC_TOP_PATH').'/pc';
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

	public static function list_directory(string $backup_id, string $backup_num, string $share, string $path)
	{
		$full = sprintf('%s/pc/%s/%d/f%s%s',conf::get('BACKUPPC_TOP_PATH'),$backup_id,$backup_num,$share,self::_to_fs_path($path));
		if (! is_dir($full))
			throw new exception('répertoire \'%s\' introuvable ou non lisible.',$full);
		$list = scandir($full);
		foreach ($list as $name)
		{
			if (preg_match('|^attrib_([0-9a-f]+)$|i',$name,$matches))
			{
				$dir = new directory($matches[1]);
				return $dir->catalog();
			}
		}
		return [];
	}

	// renvoi l'utilisateur correspondant à une sauvegarde
	public static function get_backup_user(string $backup_id)
	{
		if (($fh = fopen(conf::hosts(),'r')) !== false)
		{
			flock($fh,LOCK_SH);
			while (! feof($fh))
			{
				$line = fgets($fh);
				if (preg_match('|^\h*([^\s#]+)\h+[01]\h+([^\s]+)|',$line,$matches) && ($matches[1] === $backup_id))
				{
					fclose($fh);
					return $matches[2];
				}
			}
			flock($fh,LOCK_UN);
			fclose($fh);
		}
		return null;
	}

	// renvoi le status d'une sauvegarde
	public static function get_backup_status(string $backup_id)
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
		exec(sprintf('%s/BackupPC_serverMesg status host\\(%s\\)',conf::get('BACKUPPC_BIN_PATH'),$backup_id),$output,$code);
//		$data['output'] = $output[0];
		if (preg_match('|^Got reply: %([^ ]+) = (\([^)]*\));$|',$output[0],$matches))
		{
			$parser = new perl_parser();
			try {
				$data = $parser->parse($matches[2]);
			}
			catch (exception $e) {
				$data['exception'] = $e->getMessage();
			}
//			$data['output'] = $output[0];
//			$data['match'] = $matches[2];
		}
		return array_replace($default,$data);
	}

	// renvoie la liste des sauvegardes appartenant à l'utilisateur $login
	public static function list_user_backups(string $login) : array
	{
		$list = [];
		if (($fh = fopen(conf::hosts(),'r')) === false)
			throw new exception(sprintf('impossible d\'ouvrir le fichier hosts de backuppc : \'%s\'',conf::hosts()));
		// block until shared lock can be acquired
		flock($fh,LOCK_SH);
		while (($line = fgets($fh)) !== false)
		{
			$line = trim($line);
			if (preg_match('|^\h*([^#\h][^\h]*)\h+[01]|',$line,$matches) && self::user_own($login,$matches[1]))
				$list[] = $matches[1];
		}
		flock($fh,LOCK_UN);
		fclose($fh);

		return $list;
	}

	protected static function lock_hosts()
	{
		$path = sprintf('%s/LOCK',conf::get('BACKUPPC_CONF_PATH'));
/*		if ( open($lockFd, ">", "$s->{ConfDir}/LOCK") ) {
        flock($lockFd, LOCK_EX);
        $locked = 1;*/
	}

	protected static function unlock_hosts()
	{
		$path = sprintf('%s/LOCK',conf::get('BACKUPPC_CONF_PATH'));
/*		if ( open($lockFd, ">", "$s->{ConfDir}/LOCK") ) {
        flock($lockFd, LOCK_EX);
        $locked = 1;*/
	}

	public static function read_hosts()
	{
		$path = sprintf('%s/hosts',conf::get('BACKUPPC_CONF_PATH'));
		self::lock_hosts();
		$lines = file($path);
		self::unlock_hosts();
		$list = [];
		foreach ($lines as $line)
		{
			if (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches))
				$list[] = $matches[1];
		}
		return $list;
	} 

	// met à jour le fichier hosts de backuppc
	public static function update(string $login, string $host)
	{
		$found = false;
		$lines = [];
		$backup_id = self::backup_id($login,$host);
		if (($fh = fopen(conf::get('BACKUPPC_CONF_PATH').'/hosts','c+')) === false)
			throw new exception('impossible d\'ouvrir le fichier hosts de backuppc : \'%s\'',conf::get('BACKUPPC_CONF_PATH').'/hosts');
		// block until exclusive lock can be acquired
		flock($fh,LOCK_EX);
		while (($line = fgets($fh)) !== false)
		{
			$line = trim($line);
			if (preg_match('|^\h*([^#\h][^\h]*)\h+([01])\h+([^\h]+)(?:\h+([^\h#]+))?\h*(?:#.*)?$|',$line,$matches) && ($matches[1] === $backup_id))
			{
				$lines[] = sprintf('%s	0	%s%s',$backup_id,$login,isset($matches[4])?'	'.$matches[4]:'');
				$found = true;
			}
			else
				$lines[] = $line;
		}
		if (! $found)
			$lines[] = sprintf('%s	0	%s%s',$backup_id,$login,isset($matches[4])?'	'.$matches[4]:'');
		ftruncate($fh,0);
		foreach ($lines as $line)
			fwrite($fh,$line.PHP_EOL);
		flock($fh,LOCK_UN);
		fclose($fh);
	}

}