<?php

return [
	'auth' => 'authentification',
	'auth_title' => 'Service BackupPC',
	'auth_require' => 'authentification requise',
	'auth_login' => 'identifiant AGALAN',
	'password' => 'mot de passe',
	'connect' => 'connexion',
	'site_title' => 'Sauvegarde OSUG',
	'select_source' => 'sélectionnez la source',
	'disconnect' => 'déconnexion',
	'install' => 'instructions d\'installation',
	'full_ui' => 'interface complète',
	'do_backup' => 'sauvegarde manuelle',
	'status' => 'état',
	'manage' => 'sauvegardes',
	'configure' => 'configuration',
	'unknown' => 'inconnu(e)',
	'none' => 'aucun(e)',
	'failed' => 'échec',
	'missing' => 'manquant(e)',
	'impossible' => 'impossible',
	'account_status' => 'état du compte sauvegardé',
	'bpc_status' => 'état du service backuppc',
	'diagnostic' => 'diagnostique sur',
	'known_ip' => 'IP actuelle connue',
	'save_ip' => 'IP enregistrée',
	'login' => 'identifiant de connexion',
	'backup' => 'sauvegarde manuelle',
	'quota' => 'utilisation du quota',
	'status' => 'statut',
	'reason' => 'raison',
	'last_success' => 'dernière sauvegarde réussie',
	'fails' => 'nombre d\'échecs',
	'next_wake' => 'prochain éveil',
	'cert_cn' => 'nom du certificat',
	'ping' => 'réponse au ping',
	'tcp22' => 'connexion au port TCP 22',
	'ssh' => 'connexion SSH',
	'rsync' => 'rsync',
	'name' => 'nom',
	'size' => 'taille',
	'date' => 'date',
	'zip_create' => 'créer un zip',
	'existing_files' => 'fichiers disponibles',
	'recover_files' => 'fichiers à récupérer',
	'archives' => 'archives téléchargeables',
	'no_cert' => 'aucun certificat reçu',
	'saved_paths' => 'chemins sauvegardés (un par ligne)',
	'excluded_paths' => 'chemins exclus (un par ligne)',
	'apply_config' => 'appliquer',
	'config_applied' => 'configuration appliquée',
	'example' => 'exemple',
	'exclude_help' => [
		[
			'si la chaine ne commence pas par "/" elle correspond à un nom de fichier ou de répertoire n\'importe où dans la hiérarchie des fichiers',
			'tmp',
			'exclu tous les fichiers ou répertoires nommés "tmp"'
		],
		[
			'si la chaine commence par "/" alors elle est accolée au chemin sauvegardé.',
			'/tmp',
			'exclu un fichier ou répertoire nommé "tmp" du répertoire sauvegardé.'
		],
		[
			'si la chaine se termine par "/" allors elle correspond à un nom de répertoire.',
			'tmp/',
			'exclu tous répertoires nommés "tmp".'
		],
		[
			'un "*" correspond à n\'importe quelle suite de caractères sans "/".',
			'*.txt',
			'exclu tous les fichiers dont le nom fini par ".txt"'
		],
		[
			'un ’?’ correspond à n\'importe quel caractère sauf "/".',
			'tmp??',
			'exclu tous fichiers ou répertoires dont le nom est "tmp" suivit de deux caractères.'
		],
		[
			'un ’[’ introduit une classe de caractères, comme [a-z] ou [[:alpha:]].',
			'tmp[0-9][0-9]',
			'exclu tous les fichiers ou répertoires dont le nom est "tmp" suivit de deux chiffres.'
		]
	],
	'vpn_warning' => 'ATTENTION : L\'installation doit ce faire depuis le bureau. N\'essayez pas d\'installer depuis le VPN.',
	'script_warning' => 'ATTENTION : Ce programme à une durée de validité finie de quelques heures. Au-delà il ne fonctionnera plus à moins d\'être à nouveau téléchargé.',
	'overquota' => 'Quota de sauvegarde dépassé',
	'admin' => 'administration',
	'check-backup' => 'vérifier sauvegardes',
	'check-access' => 'vérifier connexion',
	'check-quota' => 'vérifier quota',
	'delete-queue' => 'liste de suppressions',
	'files-catalog' => 'catalogue des fichiers',
	'restore-cart' => 'liste de récupération',
	'trash-bucket' => 'poubelle'

];