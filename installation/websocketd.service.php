[Unit]
Description=websocketd

[Service]
ExecStart=/usr/sbin/websocketd --address=127.0.0.1 --port=11080 <?= $this['HTTP_ROOT'] ?>/websocket.php
User=backuppc
Group=backuppc

[Install]
WantedBy=multi-user.target
