<?php

return (function () {
	$config = [
		'X509_ID_PREFIX' => '/C=FR/ST=France/L=Grenoble/O=UGA/OU=BACKUPPC', // Préfixe x509 pour les certificats backuppc
		'CA_VALIDITY_DAYS' => '3650', // Nombre de jours de validité du certificat racine de la CA backuppc
		'CRT_VALIDITY_DAYS' => '3650', // Nombre de jours de validités des certificats utilisateurs
		'CA_PATH' => '/etc/backuppc/CA', // Chemin répertoire CA backuppc
		'BACKUPPC_CONF_PATH' => '/etc/backuppc', // Chemin configuration backuppc
		'BACKUPPC_CGI_PATH' => '/usr/share/backuppc/cgi-bin/BackupPC_Admin', // Chemin du script cgi perl de backuppc 
		'BACKUPPC_BIN_PATH' => '/usr/local/BackupPC/bin', // chemin des exécutables backuppc
		'BACKUPPC_TOP_PATH' => '/data/BackupPC', // chemin des exécutables backuppc
		'DYNIP_VALIDITY' => 5, // durée de validité des adresses IP dynamiques collectées en secondes
		'DNS_SUFFIX' => '.backuppc', // suffixe ajouté aux noms des machines pour éviter les collisions avec des domaines DNS existants 
		'CA_KEY_PW' => 'wk3a48Ifr5L', // Mot de passe de la clé CA backuppc
		'URI_MAX_LEN' => '255', // Longueur maximum URI accépté par le service HTTP
		'SERVER_NAME' => 'backup.osug.fr', // Apache servername
		'HTTP_ROOT' => '/etc/backuppc/http', // HTTP Service root
		'MAX_QUOTA' => 100000000000
	];

	// Distinguish Name administrateur pour l'installation
	$config['ADMIN_DN'] = 'CN=admin,'.implode(',',array_reverse(explode('/',substr($config['X509_ID_PREFIX'],1))));
	
	// Chemin du fichier de configuration minimal openssl (pour service.php)
	$config['SSL_CNF'] = $config['BACKUPPC_CONF_PATH'].'/openssl.cnf';

	return $config;
})();
