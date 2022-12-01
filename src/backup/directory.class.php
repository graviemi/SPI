<?php

namespace backup;

class directory
{
	const BPC_ATTRIB_TYPE_XATTR = '17565353';

	protected $path;
	protected $contents;
	protected $index;

	function __construct(string $md5)
	{
		$first_dir = sprintf('%02x',hexdec(substr($md5,0,2)) & 254);
		$last_dir = sprintf('%02x',hexdec(substr($md5,2,2)) & 254);
		if (is_file($this->path = sprintf('%s/pool/%s/%s/%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$first_dir,$last_dir,$md5)))
			$this->contents = file_get_contents($this->path);
		elseif (is_file($this->path = sprintf('%s/cpool/%s/%s/%s',_bootstrap::get('BACKUPPC_TOP_PATH'),$first_dir,$last_dir,$md5)))
			$this->contents = zlib_decode(file_get_contents($this->path));
		else
			throw new exception('impossible de trouver le fichier \'%s\'',$this->path);
	}

	protected function _read_int()
	{
		$value = 0;
		$i = 0;

		do {
			$byte = ord($this->contents[$this->index]);
			$value = $value + (($byte & 127) << ($i * 7));
			$i++;
			$this->index++;
		} while (($byte & 128) === 128);

		return $value;
	}

	protected function _read_string(int $length)
	{
		$string = substr($this->contents,$this->index,$length);
		$this->index += $length;

		return $string;
	}

	protected function _read_entry()
	{
		$data = [];
		$data['name'] = $this->_read_string($this->_read_int());
		$data['nxattr'] = $this->_read_int();
		$data['type'] = $this->_read_int();
		$data['mtime'] = $this->_read_int();
		$data['mode'] = $this->_read_int();
		$data['uid'] = $this->_read_int();
		$data['gid'] = $this->_read_int();
		$data['size'] = $this->_read_int();
		$data['inode'] = $this->_read_int();
		$data['compress'] = $this->_read_int();
		$data['nlinks'] = $this->_read_int();
		$data['digest'] = $this->_read_string($this->_read_int());
		return $data;
	}

	public function catalog()
	{
		$catalog = [];
		if (bin2hex(substr($this->contents,0,4)) !== self::BPC_ATTRIB_TYPE_XATTR)
			throw new exception('prefixe du fichier catalogue \'%s\' incorrecte',$this->path);
		$this->index = 4;
		while ($this->index < strlen($this->contents))
		{
			$entry = $this->_read_entry();
			$catalog[$entry['name']] = $entry;
		}
		return $catalog;
	}
}