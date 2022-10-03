<?php

return [
	'auth' => 'authentication',
	'auth_title' => 'BackupPC service',
	'auth_require' => 'authentication required',
	'auth_login' => 'AGALAN identifier',
	'password' => 'password',
	'connect' => 'connect',
	'site_title' => 'OSUG Backup',
	'select_source' => 'select source',
	'disconnect' => 'disconnect',
	'install' => 'install instructions',
	'full_ui' => 'full interface',
	'do_backup' => 'start manual backup',
	'status' => 'status',
	'manage' => 'backups',
	'configure' => 'configuration',
	'unknown' => 'unknown',
	'none' => 'none',
	'failed' => 'failed',
	'missing' => 'missing',
	'impossible' => 'impossible',
	'account_status' => 'backuped account status',
	'bpc_status' => 'backuppc status',
	'diagnostic' => 'diagnostic on',
	'known_ip' => 'current known IP',
	'save_ip' => 'registered IP',
	'login' => 'account login',
	'backup' => 'manual backup',
	'quota' => 'used quota',
	'status' => 'status',
	'reason' => 'reason',
	'last_success' => 'last successful save',
	'fails' => 'fail count',
	'next_wake' => 'next wakeup',
	'cert_cn' => 'certificate common name',
	'ping' => 'ping response',
	'tcp22' => 'port 22 TCP connection',
	'ssh' => 'SSH connection',
	'rsync' => 'rsync',
	'name' => 'name',
	'size' => 'size',
	'date' => 'date',
	'zip_create' => 'create zip',
	'existing_files' => 'existing files',
	'recover_files' => 'files to recover',
	'archives' => 'downloadable archives',
	'no_cert' => 'no certificate recieved',
	'saved_paths' => 'backuped paths (one per line)',
	'excluded_paths' => 'excluded paths (one per line)',
	'apply_config' => 'apply',
	'config_applied' => 'configuration applied',
	'example' => 'example',
	'exclude_help' => [
		[
			'if the pattern do not start with a "/" it will match a file or directory name anywhere in the hierarchy of files',
			'tmp',
			'exclude all files or directories named "tmp"'
		],
		[
			'if the pattern starts with a / then it is anchored to the saved path.',
			'/tmp',
			'exclude file or directory named "tmp" in the saved path directory.'
		],
		[
			'if the pattern ends with a / then it will match only directory names.',
			'tmp/',
			'exclude all directories named "tmp".'
		],
		[
			'a ’*’ matches any path component, but it stops at slashes.',
			'*.txt',
			'exclude all files whose name finish with ".txt"'
		],
		[
			'a ’?’ matches any character except a slash (/).',
			'tmp??',
			'exclude all files or directories whose name is "tmp" followed by two characters'
		],
		[
			'a ’[’ introduces a character class, such as [a-z] or [[:alpha:]].',
			'tmp[0-9][0-9]',
			'exclude all files or directories whose name is "tmp" followed by two digits'
		]
	],
	'vpn_warning' => 'WARNING : Installation must be done from office. Do not try to install from VPN.',
	'script_warning' => 'NOTE : This script as a few hours validity. Pass this period it must be downloaded again.',
	'overquota' => 'Backup quota exceeded',
	'admin' => 'administration',
	'check-backup' => 'check backups',
	'check-access' => 'check access',
	'check-quota' => 'check quota',
	'delete-queue' => 'delete queue',
	'files-catalog' => 'files catalog',
	'restore-cart' => 'restoration list',
	'trash-bucket' => 'trash bin'
];