<?php

$data = require(__DIR__.'/http/config.php');

?><VirtualHost *:80>
	ServerName <?= $data['SERVER_NAME'] ?> 
	RedirectPermanent / https://<?= $data['SERVER_NAME'] ?>/simple/
</VirtualHost>

<VirtualHost *:443>
	ServerName <?= $data['SERVER_NAME'] ?> 
	DocumentRoot <?= $data['HTTP_ROOT'] ?>/root/
	Alias /backuppc/image/ /usr/share/backuppc/image/
	Alias /public/ <?= $data['HTTP_ROOT'] ?>/root/
	AliasMatch ^/.*$ <?= $data['HTTP_ROOT'] ?>/services.php
	SSLEngine on
	SSLCertificateFile /etc/apache2/ssl/<?= $data['SERVER_NAME'] ?>.crt.pem
	SSLCertificateKeyFile /etc/apache2/ssl/<?= $data['SERVER_NAME'] ?>.key.pem
	SSLCACertificateFile <?= $data['CA_CRT_PATH'] ?> 
	SSLOptions StdEnvVars
	SSLVerifyClient require
	ErrorLog /var/log/apache2/<?= $data['SERVER_NAME'] ?>.error.log
	CustomLog /var/log/apache2/<?= $data['SERVER_NAME'] ?>.access.log combined
	<Location /install/>
		SSLVerifyClient none
		AuthBasicProvider ldap
		AuthLDAPURL ldap://ldap.osug.fr/ou=people,ou=osug-tous,dc=osug,dc=fr?uid?one?(objectClass=posixAccount)
		AuthType basic
		AuthName "Identifiants Agalan"
		Require valid-user
	</Location>
	<Location /simple/>
		AuthBasicProvider ldap
		AuthLDAPURL ldap://ldap.osug.fr/ou=people,ou=osug-tous,dc=osug,dc=fr?uid?one?(objectClass=posixAccount)
		AuthType basic
		AuthName "Identifiants Agalan"
		Require valid-user
	</Location>
	<Location /backuppc/>
		AuthBasicProvider ldap file
		AuthLDAPURL ldap://ldap.osug.fr/ou=people,ou=osug-tous,dc=osug,dc=fr?uid?one?(objectClass=posixAccount)
		AuthUserFile /etc/backuppc/htpasswd
		AuthType basic
		AuthName "Identifiants Agalan"
		Require valid-user
	</Location>
	<Directory <?= $data['HTTP_ROOT'] ?>>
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
