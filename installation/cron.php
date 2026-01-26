0 4 * * * backuppc <?= $this['BACKUPPC_CONF_PATH'] ?>/update_quotas.php
0 0 * * * backuppc find <?= $this['BACKUPPC_TOP_PATH'] ?>/tmp/ -type f -mtime +30 -delete
