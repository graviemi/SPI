<VirtualHost *:80>
	ServerName <?= $this['SERVER_NAME'] ?>  
	RedirectPermanent / https://<?= $this['SERVER_NAME'] ?>/
</VirtualHost>

<VirtualHost *:443>
	ServerName <?= $this['SERVER_NAME'] ?> 
	DocumentRoot <?= $this['HTTP_ROOT'] ?>/http/
	Alias /public/ <?= $this['HTTP_ROOT'] ?>/http/
	Alias /favicon.ico <?= $this['HTTP_ROOT'] ?>/http/BackupPC/favicon.ico
	RequestHeader set BACKUP_ID "%{SSL_CLIENT_S_DN_CN}s"
	ProxyPass "/websocket/" "ws://127.0.0.1:11080/"
	AliasMatch ^/.*$ <?= $this['HTTP_ROOT'] ?>/services.php
	SSLEngine on
	SSLCertificateFile /etc/apache2/ssl/<?= $this['SERVER_NAME'] ?>.crt.pem
	SSLCertificateKeyFile /etc/apache2/ssl/<?= $this['SERVER_NAME'] ?>.key.pem
	SSLCACertificateFile <?= $this['CA_ROOT'] ?>/crt.pem 
	SSLOptions StdEnvVars
	SSLVerifyClient optional
	ErrorLog /var/log/apache2/<?= $this['SERVER_NAME'] ?>.error.log
	CustomLog /var/log/apache2/<?= $this['SERVER_NAME'] ?>.access.log combined
	<Directory <?= $this['HTTP_ROOT'] ?>/>
		AllowOverride None
		Require all granted
	</Directory>
	<IfModule !mod_php7.c>
		<IfModule proxy_fcgi_module>
    		<IfModule setenvif_module>
    			SetEnvIfNoCase ^Authorization$ "\(.+\)" HTTP_AUTHORIZATION=$1
    		</IfModule>
    		<FilesMatch ".+\.php$">
       			SetHandler "proxy:unix:/run/php/fpm-backup.sock|fcgi://localhost"
    		</FilesMatch>
		</IfModule>
	</IfModule>
</VirtualHost>
