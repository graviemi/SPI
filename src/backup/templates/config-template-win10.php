$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $this['username'] ?>'];
$Conf{RsyncShareName} = ['<?= $this['home'] ?>/Documents'];
$Conf{RsyncArgsExtra} = ['--exclude-from','<?= $this['excludes_path']  ?>'];
$Conf{RsyncClientPath} = 'c:\\cygwin\\bin\\rsync';
