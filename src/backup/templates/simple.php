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
		<link href="/public/styles/tree.css" rel="stylesheet">
		<style type="text/css">
    	body {
			height:100vh;
			display:flex;
			flex-direction:column;
    		background-color: #eee;
    	}
    	.nav-tabs {
			border-bottom: 1px solid #8e9296;
			padding: 8px 8px 0 8px;
		}
		.nav-tabs .nav-item.show .nav-link, .nav-tabs .nav-link.active {
			border-color: #8e9296 #8e9296 #fff;
		}
		.nav-tabs .nav-item.show .nav-link, .nav-tabs .nav-link.active:hover {
			border-bottom-color: #fff;
			color: #495057;
		}
		.nav-tabs .nav-item.show .nav-link, .nav-tabs .nav-link:hover {
			border-bottom-color: #8e9296;
			color: #88f;
		}
		.tab-content {
			background-color: #fff;
			flex-grow: 1;
		}

		table.backup-browse th {
			position: sticky;
			top: 0;
		}
	</style>
    <title>Sauvegarde</title>
  </head>
  <body>
  	<div class="container-fluid p-2">
		<div class="row">
			<div class="col">
				<label for="user-backups-list">Selectionnez la source</label>
			</div>
			<div class="col text-end">
				<button class="btn btn-dark btn-sm" onclick="backuppc.logout()">deconnexion (<?= self::$username ?>)</button>
				<?= (self::$backup_id === null)?'<a href="/install" class="btn btn-warning btn-sm" role="button">rapport d\'installation.</a>':'' ?>
				<a href="/backuppc/main" class="btn btn-primary btn-sm" role="button">interface complète</a>
			</div>
		</div>
		<div class="row">
			<div class="col">
				<select id="user-backups-list" class="form-select" onchange="backuppc.update_all(this.value)"></select>
			</div>
			<div class="col">
				<button id="full_save" type="button" class="btn btn-primary" disabled="" onclick="backuppc.start_backup('doFull')">sauvegarder</button>
				<button id="stop_save" type="button" class="btn btn-danger" disabled="" onclick="backuppc.stop_backup()">arrêter</button>
			</div>
		</div>
	</div>
	<ul class="nav nav-tabs" id="myTab" role="tablist">
<?php

$tabs = [
	['status','État',true],
	['restore','Restauration',false]/*,
	['source','Source',false],
	['config','Configuration',false]*/
];

foreach ($tabs as $tab)
{
	printf('		<li class="nav-item">
			<button class="nav-link%s" id="%s-tab" data-bs-toggle="tab" data-bs-target="#%s" type="button" role="tab" aria-controls="%s" aria-selected="%s">%s</button>
		</li>'.PHP_EOL,($tab[2])?' active':'',$tab[0],$tab[0],$tab[0],($tab[2])?'true':'false',$tab[1]);
}

?><!--		<li class="nav-item" role="presentation">
			<button class="nav-link active" id="status-tab" data-bs-toggle="tab" data-bs-target="#status" type="button" role="tab" aria-controls="sauvegarde" aria-selected="true">État</button>
		</li>
		<li class="nav-item" role="presentation">
			<button class="nav-link" id="restauration-tab" data-bs-toggle="tab" data-bs-target="#restauration" type="button" role="tab" aria-controls="restauration" aria-selected="false">Restauration</button>
		</li>-->
	</ul>
	<div class="tab-content" id="myTabContent">
<?php

foreach ($tabs as $tab)
{
	printf('		<div class="tab-pane fade%s" id="%s" role="tabpanel" aria-labelledby="%s-tab">'.PHP_EOL,($tab[2])?' show active':'',$tab[0],$tab[0]);
	require __DIR__.'/tabs/'.$tab[0].'.php';
	echo '		</div>'.PHP_EOL;
}

?>
	</div>
<!--	<div id="just-wait" class="d-flex justify-content-center">
		<div class="spinner-border text-primary text-center">
			<span class="visually-hidden">Loading...</span>
		</div>
	</div>-->
	<div id="important-message" class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 id="modal-title" class="modal-title"></h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div id="modal-body" class="modal-body"></div>
				<div class="modal-footer">
					<button id="modal-confirm" type="button" class="btn btn-primary" data-bs-dismiss="modal"></button>
				</div>
			</div>
		</div>
	</div>
	<script src="/public/scripts/bootstrap.bundle.min.js"></script>
	<script src="/public/scripts/aja.min.js"></script>
    <script src="/public/scripts/BackupPC.js"></script>
    <script src="/public/scripts/Websocket.js"></script>
	<script type="text/javascript">
		var backuppc = new BackupPC('<?= self::$username ?>',<?= (self::$backup_id === null)?'null':'\''.self::$backup_id.'\'' ?>,'<?= self::$session->id() ?>');
	</script>
  </body>
</html>
