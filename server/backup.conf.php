<?php

$data = require(__DIR__.'/config.php');

?><VirtualHost *:80>
	ServerName <?= $data['SERVER_NAME'] ?> 
	RedirectPermanent / https://<?= $data['SERVER_NAME'] ?>/backuppc/
</VirtualHost>

<VirtualHost *:443>
	ServerName <?= $data['SERVER_NAME'] ?> 
	DocumentRoot <?= $data['DOCUMENT_ROOT'] ?> 
	Alias /backuppc/image/ /usr/share/backuppc/image/
	AliasMatch ^/.*$ <?= $data['DOCUMENT_ROOT'] ?>/services.php
	SSLEngine on
	SSLCertificateFile /etc/apache2/ssl/<?= $data['SERVER_NAME'] ?>.crt.pem
	SSLCertificateKeyFile /etc/apache2/ssl/<?= $data['SERVER_NAME'] ?>.key.pem
	SSLCACertificateFile <?= $data['CA_CRT_PATH'] ?> 
	SSLOptions StdEnvVars
	SSLVerifyClient require
	<Location /backuppc/>
		AuthBasicProvider ldap file
		AuthLDAPURL ldap://ldap.osug.fr/ou=people,ou=osug-tous,dc=osug,dc=fr?uid?one?(objectClass=posixAccount)
		AuthUserFile /etc/backuppc/htpasswd
		AuthType basic
		AuthName "BackupPC"
		Require valid-user
	</Location>
	<Directory <?= $data['DOCUMENT_ROOT'] ?>>
		AllowOverride All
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
