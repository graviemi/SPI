<?php

namespace backup;

?><div class="scrollable">
	<table class="table table-hover">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th><?= lang::uf('backup-id') ?></th>
				<th><?= lang::uf('user-id') ?></th>
				<th><?= lang::uf('ssh-user') ?></th>
				<th><?= lang::uf('ssh-key') ?></th>
			</tr>
		</thead>
		<tbody id="admin-backups-list"></tbody>
	</table>
	<div class="container-fluid">
		<div class="row">
			<div class="col" style="padding:2px">
				<button id="check-backup" type="button" class="btn btn-primary" onclick="backuppc.check_backup()"><?= lang::uf('check-backup') ?></button>
				<button id="check-access" type="button" class="btn btn-primary" onclick="backuppc.check_access()"><?= lang::uf('check-access') ?></button>
				<button id="check-quota" type="button" class="btn btn-primary" onclick="backuppc.check_quota()"><?= lang::uf('check-quota') ?></button>
			</div>
		</div>
		<div class="row">
			<table class="table">
				<thead id="admin-console-head"></thead>
				<tbody id="admin-console-body"></tbody>
			</table>
		</div>
	</div>
	<h1>Bientôt...</h1>
</div>
