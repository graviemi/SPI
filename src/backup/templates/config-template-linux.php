$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $this['username'] ?>'];
$Conf{RsyncShareName} = [<?php

$comma = '';
foreach ($this['shares'] as $path)
{
	printf('%s\'%s\'',$comma,$path);
	$comma = ',';
}

?>];
