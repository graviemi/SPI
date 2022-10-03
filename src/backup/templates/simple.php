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
				<a href="<?= conf::get('DOCUMENTATION_URL') ?>" class="btn btn-warning btn-sm" role="button" target="_blank"><?= lang::_('install') ?></a>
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
			</div>
		</div>
	</div>
	<ul class="nav nav-tabs" id="myTab" role="tablist">
<?php

$tabs = [
	['status','status',true],
	['restore','manage',false],
//	['source','Source',false],
	['config','configure',false]
];

foreach ($tabs as $tab)
	printf('		<li class="nav-item">
			<button class="nav-link%s" id="%s-tab" data-bs-toggle="tab" data-bs-target="#%s" type="button" role="tab" aria-controls="%s" aria-selected="%s">%s</button>
		</li>'.PHP_EOL,($tab[2])?' active':'',$tab[0],$tab[0],$tab[0],($tab[2])?'true':'false',lang::uf($tab[1]));

if (self::$is_admin)
	printf('		<li class="nav-item">
			<button class="nav-link" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin" type="button" role="tab" aria-controls="admin" aria-selected="false">%s</button>
		</li>'.PHP_EOL,lang::uf('admin'));

?>
	</ul>
	<div class="tab-content" id="myTabContent">
<?php

foreach ($tabs as $tab)
{
	printf('		<div class="tab-pane fade%s" id="%s" role="tabpanel" aria-labelledby="%s-tab">'.PHP_EOL,($tab[2])?' show active':'',$tab[0],$tab[0]);
	require __DIR__.'/tabs/'.$tab[0].'.php';
	echo '		</div>'.PHP_EOL;
}
if (self::$is_admin)
{
	echo '		<div class="tab-pane fade" id="admin" role="tabpanel" aria-labelledby="admin-tab">'.PHP_EOL;
	require __DIR__.'/tabs/admin.php';
	echo '		</div>'.PHP_EOL;
}

?>
	</div>
	<script src="/public/scripts/bootstrap.bundle.min.js"></script>
	<script src="/public/scripts/aja.min.js"></script>
    <script src="/public/scripts/BackupPC.js"></script>
    <script src="/public/scripts/Websocket.js"></script>
	<script type="text/javascript">
		var backuppc = new BackupPC(<?= (self::$certificate_cn === null)?'null':'\''.self::$certificate_cn.'\'' ?>,'<?= self::$language ?>');
	</script>
  </body>
</html>
