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
		<div class="accordion m-2" id="accordion">
			<div class="accordion-item">
				<h2 class="accordion-header" id="head0">
					<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse0" aria-expanded="true" aria-controls="collapse0">
						<strong>Analyse de votre configuration</strong>
					</button>
				</h2>
				<div id="collapse0" class="accordion-collapse collapse show" aria-labelledby="head0" data-bs-parent="#accordion">
					<div class="accordion-body">
						<div class="row">
							<div class="col text-end fw-bold">Nom d'utilisateur :</div>
							<div class="col text-primary fw-bold"><?= self::$username ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Comptes sauvegardés :</div>
							<div class="col text-primary fw-bold"><?php
								$report = self::_installation_report();
								foreach ($report['accounts'] as $name)
									printf('%s<br/>%s',$name,PHP_EOL);
							?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Votre IP :</div>
							<div class="col text-primary fw-bold"><?= $report['ip'] ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Réponse au ping :</div>
							<div class="col<?= ($report['ping'])?' text-success':' text-danger' ?> fw-bold"><?= ($report['ping'])?'succès':'pas de réponse' ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Accés port 22 :</div>
							<div class="col<?= ($report['tcp'])?' text-success':' text-danger' ?> fw-bold"><?= ($report['tcp'])?'connexion réussie':'connexion impossible' ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Connexion SSH :</div>
							<div class="col<?= ($report['ssh'])?' text-success':' text-danger' ?> fw-bold"><?= ($report['ssh'])?'connexion réussie':'connexion impossible' ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">RSync :</div>
							<div class="col<?= ($report['rsync'] === false)?' text-danger':' text-success' ?> fw-bold"><?= ($report['rsync'] === false)?'introuvable':$report['rsync'] ?></div>
						</div>
						<div class="row">
							<div class="col text-end fw-bold">Certificat BackupPC :</div>
							<div class="col<?= ($report['cert'])?' text-success':' text-danger' ?> fw-bold"><?= ($report['cert'])?self::$backup_id:'non présent' ?></div>
						</div>
					</div>
				</div>
			</div>
			<div class="accordion-item">
				<h2 class="accordion-header bg-secondary" id="head1">
					<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1" aria-expanded="false" aria-controls="collapse1">
						<strong>Rapport d'installation</strong>
					</button>
				</h2>
				<div id="collapse1" class="accordion-collapse collapse" aria-labelledby="head1" data-bs-parent="#accordion">
					<div class="accordion-body">
<?php

if ($report['count'] === 0)
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> Vous n\'avez aucun compte sauvegardé.</p>';
if (! $report['ping'])
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> Votre machine ne répond pas au ping. Le pare-feu du système doit laisser passer les pings pour que BackupPC puisse vérifier qu\'elle est bien allumée.</p>';
if (! $report['tcp'])
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> La connexion sur le port 22 de votre machine est impossible. Vous n\'avez peut-être pas de serveur SSH installé.</p>';
if (! $report['ssh'])
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> La connexion SSH à échoué. Vous n\'acceptez peut-être pas la clé SSH publique de BackupPC.</p>';
if (! $report['rsync'])
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> La commande "Rsync" n\'a pas été trouvée.</p>';
if (! $report['cert'])
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> Vous devez obtenir et installer un certificat sur votre navigateur.</p>';
if (($report['count'] > 0) && $report['ping'] && $report['tcp'] && $report['ssh'] && $report['rsync'] && $report['cert'])
	echo '<p class="bi-check2-square text-success fw-bold"> L\'installation est correcte.</p>';
else
	echo '<p class="bi-exclamation-diamond text-danger fw-bold"> L\'installation n\'est pas complète veuillez suivre les instructions d\'installation correspondantes à votre système.</p>';

?>
					</div>
				</div>
			</div>
			<div class="accordion-item">
				<h2 class="accordion-header" id="head2">
					<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2" aria-expanded="false" aria-controls="collapse2">
						<strong>Installation Windows 10</strong>
					</button>
				</h2>
				<div id="collapse2" class="accordion-collapse collapse" aria-labelledby="head2" data-bs-parent="#accordion">
					<div class="accordion-body">
						<p>Phase 1 : installation machine. Une seule fois par machine.<?= ($report['ping'] && $report['tcp'] && $report['ssh'] && $report['rsync'])?' (non nécessaire dans votre cas)':'' ?></p> 
						<ol>
							<li>Cliquer sur <a href="/install/win10-host" download="Installation-sauvegarde-machine-windows10.ps1">le lien de téléchargement de "Installation-sauvegarde-machine-windows10.ps1"</a> le programme d'installation de la machine Windows 10 (droits administrateur nécessaires).</li>
							<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
							<li>Faites un clique droit et choisissez "Exécuter avec PowerShell".</li>
							<li>Choisissez un compte administrateur et connectez-vous.</li>
							<li>Actualisez le rapport pour voir si l'installation a réussie.</li>
						</ol>
						<p>Phase 2 : installation de ce compte utilisateur</p>
						<ol>
							<li>Cliquer sur <a href="/install/win10-user" download="Installation-sauvegarde-machine-windows10.ps1">le lien de téléchargement de "Installation-sauvegarde-compte-windows10.ps1"</a> le programme d'installation du compte utilisateur.</li>
							<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
							<li>Faites un clique droit et choisissez "Exécuter avec PowerShell" (le programme vous est dédié et doit être exécuté dans le 10 minutes suivant son téléchargement).</li>
							<li>Si vous utilisez Firefox ajoutez le certificat "backuppc.pfx" présent dans le dossier "téléchargements".</li>
							<li>Actualisez le rapport pour voir si l'installation a réussie.</li>
						</ol>
					</div>
				</div>
			</div>
			<div class="accordion-item">
				<h2 class="accordion-header" id="head3">
					<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3" aria-expanded="false" aria-controls="collapse3">
						<strong>Installation MacOS X</strong>
					</button>
				</h2>
				<div id="collapse3" class="accordion-collapse collapse" aria-labelledby="head3" data-bs-parent="#accordion">
					<div class="accordion-body">
					</div>
				</div>
			</div>
			<div class="accordion-item">
				<h2 class="accordion-header" id="head4">
					<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4" aria-expanded="false" aria-controls="collapse4">
						<strong>Installation Linux</strong>
					</button>
				</h2>
				<div id="collapse4" class="accordion-collapse collapse" aria-labelledby="head4" data-bs-parent="#accordion">
					<div class="accordion-body">
					</div>
				</div>
			</div>
		</div>
		<div class="container">
			<div class="row align-items-center">
				<div class="col text-center p-4">
					<a href="/backuppc/simple" class="btn btn-primary btn-sm" role="button">retour à BackuPC</a>
					<a href="/install/main" class="btn btn-primary btn-sm" role="button">actualiser le rapport</a>
				</div>
			</div>
		</div>
		<script src="/public/scripts/bootstrap.bundle.min.js"></script>
	</body>
</html>
