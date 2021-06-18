<?php

namespace backup;

class ssh
{
	protected $address;
	protected $login;
	protected $tcp_connect;
	protected $connection = false;
	protected $authenticated;

	public function _construct(string $address, string $login, string $public_key_path, string $private_key_path)
	{
		$this->address = $address;
		$this->login = $login;
		if (($socket = fsockopen($ip, $port, $error_code, $error_message, 1)) !== false)
		{
			fclose($socket);
			$this->tcp_connect = true;
			if (($this->connection = ssh2_connect($ip, 22, ['hostkey'=>'ssh-rsa'])) !== false)
				$this->authenticated = ssh2_auth_pubkey_file($this->connection, $this->login,$public_key_path,$private_key_path);
		}
		else
			$this->tcp_connect = false;
	}

	public function __destruct()
	{
		ssh2_disconnect($this->connection);
	}

	public function tcp_ok()
	{
		return $this->tcp_connect;
	}

	public function ssh_ok()
	{
		return $this->tcp_ok() && ($this->connection !== false);
	}

	public function auth_ok()
	{
		return $this->ssh_ok() && $this->authenticated;
	}

	public function exec(string $command)
	{
		
	}
}