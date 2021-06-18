<?php

namespace backup;

class constants_supprimee
{
	const X509_ID_PREFIX = '/C=FR/ST=France/L=Grenoble/O=UGA/OU=BACKUPPC'; // Préfixe x509 pour les certificats backuppc
	const CA_VALIDITY_DAYS = '3650'; // Nombre de jours de validité du certificat racine de la CA backuppc
	const CRT_VALIDITY_DAYS = '3650'; // Nombre de jours de validités des certificats utilisateurs
	const BACKUPPC_CONF_PATH = '/etc/backuppc'; // Chemin configuration backuppc
	const BACKUPPC_CGI_PATH = '/usr/share/backuppc/cgi-bin/BackupPC_Admin'; // Chemin du script cgi perl de backuppc 
	const BACKUPPC_BIN_PATH = '/usr/share/backuppc/bin'; // chemin des exécutables backuppc
	const BACKUPPC_TOP_PATH = '/var/lib/backuppc'; // chemin des exécutables backuppc
	const DYNIP_VALIDITY = 5; // durée de validité des adresses IP dynamiques collectées en secondes
	const CA_KEY_PW = 'wk3a48Ifr5L'; // Mot de passe de la clé CA backuppc
	const URI_MAX_LEN = '255'; // Longueur maximum URI accépté par le service HTTP
	const SERVER_NAME = 'backup.osug.fr'; // Apache servername
	const HTTP_ROOT = '/etc/backuppc/http'; // HTTP Service root
	const CA_PATH = '/etc/backuppc/CA'; // Chemin répertoire CA backuppc

	// Distinguish Name administrateur pour l'installation
	public static function admin_dn()
	{
		return 'CN=admin,'.implode(',',array_reverse(explode('/',substr(self::X509_ID_PREFIX,1))));
	}
}