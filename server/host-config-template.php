
$Conf{RsyncClientCmd} = \'$sshPath -q -x -l <?= $pc_login ?> $hostIP $rsyncPath $argList+\';
$Conf{RsyncClientRestoreCmd} = \'$sshPath -q -x -l <?= $pc_login ?> $hostIP $rsyncPath $argList+\';
$Conf{RsyncShareName} = [\'/cygdrive/c/Users/<?= $pc_login ?>/Documents\',\'/cygdrive/c/Users/<?= $pc_login ?>/Desktop\'];
