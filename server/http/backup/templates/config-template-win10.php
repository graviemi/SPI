$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $login ?>'];
$Conf{RsyncShareName} = ['/cygdrive/c/Users/<?= $login ?>/Documents','/cygdrive/c/Users/<?= $login ?>/Desktop'];
