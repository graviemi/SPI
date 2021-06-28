$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $this['username'] ?>'];
$Conf{RsyncShareName} = ['/cygdrive/c/Users/<?= $this['username'] ?>/Documents','/cygdrive/c/Users/<?= $this['username'] ?>/Desktop'];
