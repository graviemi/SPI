$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $login ?>'];
$Conf{RsyncShareName} = ['/home/<?= $login ?>/Documents'];
