<?php $c = require __DIR__.'/../server/config.php' ?>

$backup_addr = "<?= $c['SERVER_NAME'] ?>"
$ps_path = "C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe"
$openssh_name = "OpenSSH.Server~~~~0.0.1.0"
$prefix_x509 = "<?= $c['X509_ID_PREFIX'] ?>"
