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
	<body>
		<div class="container">
			<div class="row">
				<div class="col text-center h3 p-4">Analyse de votre configuration :</div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Nom d'utilisateur :</div>
				<div class="col"><?= self::$username ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Comptes sauvegardés :</div>
				<div class="col"><?php
					$list = \backup\backuppc::list_user_backups(self::$username);
					$count = count($list);
					foreach ($list as $name)
						printf('%s<br/>%s',$name,PHP_EOL);
				?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Votre IP :</div>
				<div class="col"><?= $ip = self::_get_ip() ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Réponse au ping :</div>
				<div class="col"><?= ($ping = self::_check_ping($ip))?'succès':'pas de réponse' ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Accés port 22 :</div>
				<div class="col"><?= ($connect = self::_check_connect($ip,22))?'connexion réussie':'connexion impossible' ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Connexion SSH :</div>
				<div class="col"><?= ($connect && ($ssh = self::_check_ssh($ip,self::$username)))?'connexion réussie':'connexion impossible' ?></div>
			</div>
			<div class="row">
				<div class="col text-end fw-bold">Certificat BackupPC :</div>
				<div class="col"><?= ($nocert = (self::$backup_id === null))?'non présent':self::$backup_id ?></div>
			</div>
			<div class="row">
				<div class="col text-center h3 p-4">Rapport d'installation:</div>
			</div>
			<div class="row align-items-center">
				<div class="col rounded <?= ($success = (($count > 0) && $ping && $connect && $ssh && (! $nocert)))?'bg-success':'bg-warning' ?> shadow-sm p-4">
<?php

if ($count === 0)
	echo '<p class="bi-exclamation-diamond fw-bold"> Vous n\'avez aucun compte sauvegardé.</p>';
if (! $ping)
	echo '<p class="bi-exclamation-diamond fw-bold"> Votre machine ne répond pas au ping. Le pare-feu du système doit laisser passer les pings pour que BackupPC puisse vérifier qu\'elle est bien allumée.</p>';
if (! $connect)
	echo '<p class="bi-exclamation-diamond fw-bold"> La connexion sur le port 22 de votre machine est impossible. Vous n\'avez peut-être pas de serveur SSH installé.</p>';
if (! $ssh)
	echo '<p class="bi-exclamation-diamond fw-bold"> La connexion SSH à échoué. Vous n\'acceptez peut-être pas la clé publique de BackupPC. Vous pouvez la télécharger <a href="/pubkey">ici</a> est l\'installer vous même.</p>';
if ($nocert)
	echo '<p class="bi-exclamation-diamond fw-bold"> Vous devez obtenir et installer un certificat sur votre navigateur.</p>';
if ($success)
	echo '<p class="bi-check2-square fw-bold"> L\'installation est correcte.</p>';
else
	echo '<p class="bi-exclamation-diamond fw-bold"> L\'installation n\'est pas complète veuillez contacter un administrateur pour relancer le programme d\'installation.</p>';

?>
				</div>
			</div>
			<div class="row align-items-center">
				<div class="col text-center p-4">
					<a href="/backuppc/simple" class="btn btn-primary btn-sm" role="button">retour à BackuPC</a>
					<a href="/install/main" class="btn btn-primary btn-sm" role="button">actualiser le rapport</a>
				</div>
			</div>
		</div>
	</body>
</html>
