$Conf{RsyncSshArgs} = ['-e', '$sshPath -l <?= $this['username'] ?>'];
$Conf{RsyncShareName} = ['/Users/<?= $this['username'] ?>/Documents','/Users/<?= $this['username'] ?>/Desktop'];
