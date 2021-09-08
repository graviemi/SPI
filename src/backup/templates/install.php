<!doctype html>
<html lang="fr">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="apple-touch-icon" sizes="180x180" href="/public/BackupPC/apple-touch-icon.png?v=2">
		<link rel="icon" type="image/png" sizes="32x32" href="/public/BackupPC/favicon-32x32.png?v=2">
		<link rel="icon" type="image/png" sizes="16x16" href="/public/BackupPC/favicon-16x16.png?v=2">
		<link rel="mask-icon" href="/public/BackupPC/safari-pinned-tab.svg?v=2" color="#5bbad5">
		<link rel="shortcut icon" href="/public/BackupPC/favicon.ico?v=2">
		<link href="/public/styles/bootstrap.min.css" rel="stylesheet">
		<link href="/public/styles/bootstrap-icons.css" rel="stylesheet">
		<style type="text/css">
	</style>
		<title>Installation</title>
	</head>
	<body style="background-color: #eee;">
		<div class="container">
			<div class="row">
				<div class="col h3 border-bottom">Analyse de votre configuration</div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Nom d'utilisateur :</div>
				<div class="col text-primary fw-bold"><?= self::$username ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Comptes sauvegardés :</div>
				<div class="col text-primary fw-bold"><?php
					$report = self::_report($ip = self::_get_ip());
					foreach ($report['accounts'] as $name)
						printf('%s<br/>%s',$name,PHP_EOL);
				?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Votre IP :</div>
				<div class="col text-primary fw-bold"><?= $ip ?></div>
			</div>
			<div class="row">
				<div class="col h3 border-bottom">Rapport d'installation</div>
			</div>
			<div class="row">
				<div class="col fw-bold">
					<p class="<?= ($report['ping'])?'bi-check-square text-success':'bi-x-square text-danger' ?>"> Réponse ping.</p>
					<p class="<?= ($report['tcp'])?'bi-check-square text-success':'bi-x-square text-danger' ?>"> Connexion port 22.</p>
					<p class="<?= ($report['ssh'])?'bi-check-square text-success':'bi-x-square text-danger' ?>"> Connexion SSH</p>
					<p class="<?= ($report['rsync'] !== false)?'bi-check-square text-success':'bi-x-square text-danger' ?>"> Rsync.</p>
					<p class="<?= ($report['cert'])?'bi-check-square text-success':'bi-x-square text-danger' ?>"> Certificat backup.</p>
					<?php

if (($report['count'] > 0) && $report['ping'] && $report['tcp'] && $report['ssh'] && $report['rsync'] && $report['cert'])
	echo '<p class="bi-check-square text-success"> L\'installation est correcte.</p>';
else
	echo '<p class="bi-x-square text-danger"> L\'installation n\'est pas complète veuillez suivre les instructions d\'installation correspondantes à votre système.</p>';

?>
				</div>
			</div>
			<div class="row" style="display: none" id="Win">
				<div class="col">
					<h3 class="border-bottom">Installation Windows 10</h3>
					<p>Phase 1 : installation machine. Une seule fois par machine. (<span class='bi-exclamation-triangle'> droits administrateur nécessaires</span>)</p> 
					<ol>
						<li>Cliquer sur <a href="/install/win10-host" download="Installation-sauvegarde-machine-windows10.ps1">le lien de téléchargement de "Installation-sauvegarde-machine-windows10.ps1"</a> le programme d'installation de la machine Windows 10.</li>
						<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
						<li>Faites un clique droit et choisissez "Exécuter avec PowerShell".</li>
						<li>Choisissez un compte administrateur et connectez-vous.</li>
					</ol>
					<p>Phase 2 : installation du compte utilisateur.</p>
					<ol>
						<li>Cliquer sur <a href="/install/win10-user" download="Installation-sauvegarde-compte-windows10.ps1">le lien de téléchargement de "Installation-sauvegarde-compte-windows10.ps1"</a> le programme d'installation du compte utilisateur.</li>
						<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
						<li>Faites un clique droit et choisissez "Exécuter avec PowerShell" (le programme vous est dédié et doit être exécuté dans le 10 minutes suivant son téléchargement).</li>
						<li>Si vous utilisez Firefox ajoutez le certificat "<?= \backup\conf::get('SERVER_NAME') ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe).
							Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats".
							Rendez-vous dans l'Onglet "vos certificats". Cliquez sur le bouton "importer", coisissez le fichiers et cliquez sur "ouvrir".
							Validez un mot de passe vide. Redémarrez Firefox.</li>
					</ol>
					<p class="text-danger">ATTENTION : Ce programme à une durée de validité fini de quelques heures. Au-delà il ne fonctionnera plus à moins d'être à nouveau téléchargé.</p>
				</div>
			</div>
			<div class="row" style="display: none" id="Mac">
				<div class="col">
					<h3 class="border-bottom">Installation MacOS X</h3>
					<p>Phase 1 : Activation partage.</p> 
					<ol>
						<li>Ouvrir "Préférences Système". </li>
						<li>Choisir "Partage".</li>
						<li>Cocher "session à distance".</li>
					</ol>
					<p>Phase 2 : installation du compte utilisateur.</p>
					<ol>
						<li>Cliquer sur <a href="/install/macos-user" download="Installation-sauvegarde-compte-macos.sh">le lien de téléchargement de "Installation-sauvegarde-compte-macos.sh"</a> le programme d'installation du compte utilisateur.</li>
						<li>Ouvrir une fenêtre de terminal et exécuter le script (sans privilèges). "bash Installation-sauvegarde-compte-macos.sh"</li>
						<li>Si vous utilisez Firefox ajoutez le certificat "<?= \backup\conf::get('SERVER_NAME') ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe).
							Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats".
							Rendez-vous dans l'Onglet "vos certificats". Cliquez sur le bouton "importer", coisissez le fichiers et cliquez sur "ouvrir".
							Validez un mot de passe vide. Redémarrez Firefox.</li>
					</ol>
					<p class="text-danger">ATTENTION : Ce programme à une durée de validité fini de quelques heures. Au-delà il ne fonctionnera plus à moins d'être à nouveau téléchargé.</p>
				</div>
			</div>
			<div class="row" style="display: none" id="Lin">
				<div class="col">
					<h3 class="border-bottom">Installation Linux</h3>
					<p>Phase 1 : installation des logiciels nécessaires.</p> 
					<ol>
						<li>Installer et activer le serveur OpenSSH.</li>
						<li>Vérifiez que le port 22 n'est pas bloqué par le pare-feu.</li>
						<li>Installer curl si nécessaire.</li>
					</ol>
					<p>Phase 2 : installation du compte utilisateur.</p>
					<ol>
						<li>Cliquer sur <a href="/install/linux-user" download="Installation-sauvegarde-compte-linux.sh">le lien de téléchargement de "Installation-sauvegarde-compte-linux.sh"</a> le programme d'installation du compte utilisateur.</li>
						<li>Exécuter le script (sans privilèges).</li>
						<li>Si vous utilisez Firefox ajoutez le certificat "<?= \backup\conf::get('SERVER_NAME') ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe).
							Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats".
							Rendez-vous dans l'Onglet "vos certificats". Cliquez sur le bouton "importer", coisissez le fichiers et cliquez sur "ouvrir".
							Validez un mot de passe vide. Redémarrez Firefox.</li>
					</ol>
					<p class="text-danger">ATTENTION : Ce programme à une durée de validité fini de quelques heures. Au-delà il ne fonctionnera plus à moins d'être à nouveau téléchargé.</p>
				</div>
			</div>
			<div class="row align-items-center">
				<div class="col text-center p-4">
					<a href="/backuppc/simple" class="btn btn-primary btn-sm" role="button">retour à BackuPC</a>
					<a href="/install" class="btn btn-primary btn-sm" role="button">actualiser le rapport</a>
				</div>
			</div>
		</div>
		<script type="text/javascript">
			if (<?= (($report['count'] > 0) && $report['ping'] && $report['tcp'] && $report['ssh'] && $report['rsync'] && $report['cert'])?'false':'true' ?>)
			{
				let os = document.getElementById(navigator.platform.substring(0,3));
				if (os)
					os.style.display = 'block';
			}
		</script>
	</body>
</html>
