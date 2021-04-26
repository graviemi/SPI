
$Conf{RsyncClientCmd} = '$sshPath -q -x -l <?= $login ?> $hostIP $rsyncPath $argList+';
$Conf{RsyncClientRestoreCmd} = '$sshPath -q -x -l <?= $login ?> $hostIP $rsyncPath $argList+';
$Conf{RsyncShareName} = ['/home/<?= $login ?>/Documents','/home/<?= $login ?>/Desktop'];
