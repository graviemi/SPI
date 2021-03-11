<?php

define('BACKUPPC_CONF_PATH','/etc/backuppc');
define('HOSTS_PATH',BACKUPPC_CONF_PATH.'/hosts');

$uri = urldecode($_SERVER['REQUEST_URI']);
if (preg_match('|^/record/([\w\d_.]{3,40})\(([\w\d_.]{0,40})\)@([\w\d_.-]{3,40})$|i',$uri,$matches))
{
	list(,$pc_login,$ldap_login,$pc_name) = $matches;
	$pc_ip = $_SERVER['REMOTE_ADDR'];

	// add or update host configuration
	$config = sprintf('$Conf{RsyncClientCmd} = \'$sshPath -q -x -l %s $host $rsyncPath $argList+\'',$pc_login);
	$config .= PHP_EOL.sprintf('$Conf{RsyncClientRestoreCmd} = \'$sshPath -q -x -l %s $host $rsyncPath $argList+\'',$pc_login);
	$config .= PHP_EOL.sprintf('$Conf{RsyncShareName} = [\'/cygdrive/c/Users/%s/Documents\',\'/cygdrive/c/Users/%s/Desktop\']',$pc_login,$pc_login);
	$config .= PHP_EOL;
	file_put_contents(sprintf('%s/%s.pl',BACKUPPC_CONF_PATH,$pc_ip),$config);

	// update hosts file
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
else
{
	header('HTTP/1.1 404 Not Found');
	echo '<h1>Not found</h1>';
}
