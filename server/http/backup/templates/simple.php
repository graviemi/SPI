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
				<?= (self::$backup_id === null)?'<a href="/install/main" class="btn btn-warning btn-sm" role="button">rapport d\'installation.</a>':'' ?>
				<a href="/backuppc/main" class="btn btn-primary btn-sm" role="button">interface complète</a>
			</div>
		</div>
		<div class="row">
			<div class="col">
				<select id="user-backups-list" class="form-select" onchange="backuppc.update_all(this.value)"></select>
			</div>
			<div class="col">
				<button id="full_save" type="button" class="btn btn-secondary" disabled="" onclick="backuppc.start_backup('doFull')">sauvegarder</button>
				<button id="stop_save" type="button" class="btn btn-secondary" disabled="" onclick="backuppc.stop_backup()">arrêter</button>
			</div>
		</div>
  	</div>
	<ul class="nav nav-tabs" id="myTab" role="tablist">
		<li class="nav-item" role="presentation">
			<button class="nav-link active" id="status-tab" data-bs-toggle="tab" data-bs-target="#status" type="button" role="tab" aria-controls="sauvegarde" aria-selected="true">État</button>
		</li>
		<li class="nav-item" role="presentation">
			<button class="nav-link" id="restauration-tab" data-bs-toggle="tab" data-bs-target="#restauration" type="button" role="tab" aria-controls="restauration" aria-selected="false">Restauration</button>
		</li>
	</ul>
	<div class="tab-content" id="myTabContent">
		<div class="tab-pane fade show active" id="status" role="tabpanel" aria-labelledby="status-tab">
			<div class="container">
				<div class="row align-items-center">
					<div class="col text-end">IP courante :</div>
					<div class="col"><span id="host-current-ip">inconnue</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">IP fixe :</div>
					<div class="col"><span id="host-static-ip">inconnue</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">Réponse au ping :</div>
					<div class="col"><span id="check-ping">inconnue</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">Connexion SSH :</div>
					<div class="col"><span id="check-ssh">inconnue</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">Statut BackupPC :</div>
					<div class="col"><span id='backup-status'>inconnu.</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">Dernière sauvegarde réussie :</div>
					<div class="col"><span id='lastGood'>aucune</span></div>
				</div>
				<div class="row align-items-center">
					<div class="col text-end">Utilisation du quota :</div>
					<div class="col"><span id='host-quota'>en cours de calcul...</span></div>
				</div>
<!--				<div class="row align-items-center my-1">
					<div class="col text-end">Démarrer une sauvegarde :</div>
					<div class="col">
						<button id="incr_save" type="button" class="btn btn-secondary" disabled="" onclick="start_backup('doIncr')">incrémentale</button>
					</div>
				</div>-->
			</div>
		</div>
		<div class="tab-pane fade" id="restauration" role="tabpanel" aria-labelledby="restauration-tab">
			<div class="container-fluid">
				<div class="row">
					<div class="col">
						<div class="bi-hdd h5 fw-bold"> Fichiers disponibles :</div>
						<div>
							<table style="" class="table table-hover" id="backup-browse">
								<thead>
									<tr>
										<th>nom</th>
										<th>taille</th>
										<th>date</th>
										<th></th>
									</tr>
								</thead>
								<tbody id="backup-catalog">
								</tbody>
							</table>
						</div>
					</div>
					<div class="col">
						<div class="bi-cart-check h5 fw-bold"> Fichiers à récupérer : <span id="backup-share"></span></div>
						<table class="table table-hover">
							<thead>
								<tr>
									<th>
										<button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" title="vider le panier" onclick="backuppc.empty_cart()"></button>
									</th>
									<th>nom</th>
									<th>taille</th>
									<th>date</th>
								</tr>
							</thead>
							<tbody id="backup-cart">
							</tbody>
						</table>						
						<div class="py-4">
							<button id="backup-create-zip" type="button" class="btn btn-secondary btn-sm" disabled="" onclick="backuppc.create_zip()">créer un zip</button>
							<button id="backup-replace-files" type="button" class="btn btn-secondary btn-sm" disabled="" onclick="backuppc.replace_files()">remettre en place</button>
						</div>
						<div class="bi-file-zip h5 fw-bold"> Archives téléchargeables : </div>
						<table class="table table-hover">
							<thead>
								<tr>
									<th></th>
									<th>nom</th>
									<th>taille</th>
									<th>date</th>
								</tr>
							</thead>
							<tbody id="backup-archives">
							</tbody>
						</table>						
					</div>
				</div>
			</div>
		</div>
	</div>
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
	<script type="text/javascript">
		var backuppc = new BackupPC('<?= self::$username ?>',<?= (self::$backup_id === null)?'null':'\''.self::$backup_id.'\'' ?>);
	</script>
  </body>
</html>
