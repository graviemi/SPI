$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $this['username'] ?>'];
$Conf{RsyncShareName} = [<?php

$comma = '';
foreach ($this['shares'] as $path)
{
	printf('%s\'%s\'',$comma,$path);
	$comma = ',';
}

?>];
$Conf{RsyncArgsExtra} = ['--exclude-from','<?= $this['excludes_path']  ?>'];
$Conf{RsyncArgs} = [
    '--super',
    '--recursive',
    '--numeric-ids',
    '--perms',
    '--owner',
    '--group',
    '-D',
    '--times',
    '--links',
    '--hard-links',
    '--delete',
    '--delete-excluded',
    '--one-file-system',
    '--partial',
    '--log-format=log: %o %i %B %8U,%8G %9l %f%L',
    '--stats'
];
$Conf{RsyncClientPath} = '<?= $this['rsync'] ?>';
