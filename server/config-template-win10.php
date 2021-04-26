
$Conf{RsyncClientCmd} = '$sshPath -q -x -l <?= $login ?> $hostIP $rsyncPath $argList+';
$Conf{RsyncClientRestoreCmd} = '$sshPath -q -x -l <?= $login ?> $hostIP $rsyncPath $argList+';
$Conf{RsyncShareName} = ['/cygdrive/c/Users/<?= $login ?>/Documents','/cygdrive/c/Users/<?= $login ?>/Desktop'];
