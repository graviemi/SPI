<?php

namespace backup;

?><!doctype html>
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
		<link href="/public/styles/simple.css" rel="stylesheet">
		<title><?= lang::uf('site_title') ?></title>
	</head>
	<body>
		<div class="container-fluid p-2">
			<div class="row">
				<div class="col">
					<label for="user-backups-list"><?= lang::uf('select_source') ?></label>
				</div>
				<div class="col text-end">
					<button class="btn btn-dark btn-sm" onclick="backuppc.logout()"><?= lang::_('disconnect') ?> (<?= self::$username ?>)</button>
					<a href="<?= _bootstrap::get('DOCUMENTATION_URL') ?>" class="btn btn-warning btn-sm" role="button" target="_blank"><?= lang::_('install') ?></a>
					<a href="/backuppc/main" class="btn btn-primary btn-sm" role="button"><?= lang::_('full_ui') ?></a>
				</div>
			</div>
			<div class="row">
				<div class="col">
					<select id="user-backups-list" class="form-select" onchange="backuppc.update_all(this.value)"></select>
				</div>
				<div class="col">
					<button id="full_save" type="button" class="btn btn-primary" disabled="" onclick="backuppc.start_backup('doFull')"><?= lang::uf('do_backup') ?></button>
<!--				<button id="stop_save" type="button" class="btn btn-danger" disabled="" onclick="backuppc.stop_backup()">arrêter</button>-->
					<button id="update-host" type="button" class="btn btn-primary bi-arrow-repeat" onclick="backuppc.update_host()"></button>
				</div>
			</div>
		</div>
		<ul class="nav nav-tabs" id="backup" role="tablist">
<?php

$tabs = [
	['status','status',true,true,true],
	['restore','manage',false,true,false],
//	['source','Source',false,true],
	['config','configure',false,true,true],
	['admin','admin',false,false,false]
];

foreach ($tabs as $tab)
{
	if ($tab[3] || self::$is_admin)
		printf('			<li class="nav-item">
				<button id="%s-tab" class="nav-link%s" data-bs-toggle="tab" data-bs-target="#%s" type="button" role="tab" aria-controls="%s" aria-selected="%s">%s</button>
			</li>'.PHP_EOL,$tab[0],($tab[2])?' active':'',$tab[0],$tab[0],($tab[2])?'true':'false',lang::uf($tab[1]));
}

?>
		</ul>
		<div id="backup-content" class="tab-content flex-container">
<?php

foreach ($tabs as $tab)
{
	if ($tab[3] || self::$is_admin)
	{
		printf('<div id="%s" class="tab-pane fade %s%s" role="tabpanel" aria-labelledby="%s-tab">'.PHP_EOL,$tab[0],($tab[4])?'scrollable':'flex-container',($tab[2])?' show active':'',$tab[0]);
		require __DIR__.'/tabs/'.$tab[0].'.php';
		echo '</div>'.PHP_EOL;
	}
}

?>
		</div>
		<div id="console_window" tabindex="-1" class="modal">
			<div class="modal-dialog modal-fullscreen"> <!-- modal-dialog-scrollable-->
				<div class="modal-content">
					<div class="modal-header">
						<h1 class="modal-title fs-5" id="exampleModalLabel">Console</h1>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div id="console_output" style="font-family: monospace"></div>
					</div>
				</div>
			</div>
		</div>
		<script src="/public/scripts/bootstrap.bundle.min.js"></script>
		<script src="/public/scripts/aja.min.js"></script>
		<script src="/public/scripts/BackupPC.js"></script>
		<script src="/public/scripts/Websocket.js"></script>
		<script type="text/javascript">
			var backuppc = new BackupPC('<?= self::$language ?>');
		</script>
	</body>
</html>
