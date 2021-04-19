<?php

$config = [];

// Préfixe x509 pour les certificats backuppc
$config['X509_ID_PREFIX'] = '/C=FR/ST=France/L=Grenoble/O=UGA/OU=BACKUPPC';

// Nombre de jours de validité du certificat racine de la CA backuppc
$config['CA_VALIDITY_DAYS'] = '3650';

// Nombre de jours de validités des certificats utilisateurs
$config['CRT_VALIDITY_DAYS'] = '3650';

// Distinguish Name administrateur pour l'installation
$config['ADMIN_DN'] = 'CN=admin,'.implode(',',array_reverse(explode('/',substr($config['X509_ID_PREFIX'],1))));

// Chemin configuration backuppc
$config['BACKUPPC_CONF_PATH'] = '/etc/backuppc';

// Chemin du script cgi perl de backuppc 
$config['BACKUPPC_CGI_PATH'] = '/usr/share/backuppc/cgi-bin';

// Chemin du fichier hosts de backuppc
$config['HOSTS_PATH'] = $config['BACKUPPC_CONF_PATH'].'/hosts';

// Chemin du fichier des adresses des postes utilisé par lookup.php
$config['DYNHOSTS_PATH'] = $config['BACKUPPC_CONF_PATH'].'/dynhosts';

// durée de validité des adresses IP dynamiques collectées en secondes
$config['DYNIP_VALIDITY'] = 3600;

// suffixe ajouté aux noms des machines pour éviter les collisions avec des domaines DNS existants 
$config['DNS_SUFFIX'] = '.backuppc';

// Chemin répertoire CA backuppc
$config['CA_PATH'] = $config['BACKUPPC_CONF_PATH'].'/CA';

// Chemin clé CA backuppc
$config['CA_KEY_PATH'] = $config['CA_PATH'].'/key.pem';

// Mot de passe de la clé CA backuppc
$config['CA_KEY_PW'] = 'wk3a48Ifr5L';

// Chemin certificat auto-signé CA backuppc
$config['CA_CRT_PATH'] = $config['CA_PATH'].'/crt.pem';

// Chemin requête de siganture CA backuppc (fichier temporaire)
$config['CA_CSR_PATH'] = $config['CA_PATH'].'/csr.pem';

// Chemin liste de révocation CA backuppc
$config['CA_CRL_PATH'] = $config['CA_PATH'].'/crl.pem';

// Longueur maximum URI accépté par le service HTTP
$config['URI_MAX_LEN'] = '255';

// Nom du fichier modèle de configuration des postes (pour service.php)
$config['PC_TEMPLATE_PATH'] = 'host-config-template.php';

// Chemin du fichier de configuration minimal openssl (pour service.php)
$config['SSL_CNF'] = $config['BACKUPPC_CONF_PATH'].'/openssl.cnf';

// Apache servername
$config['SERVER_NAME'] = 'backup.osug.fr';

// HTTP Service root
$config['DOCUMENT_ROOT'] = $config['BACKUPPC_CONF_PATH'].'/http';

return $config;
