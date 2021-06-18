$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $login ?>'];
$Conf{RsyncShareName} = ['/Users/<?= $login ?>/Documents','/Users/<?= $login ?>/Desktop'];
