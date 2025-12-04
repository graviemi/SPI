<?php

namespace backup;

?><div class="row top-bar">
	<div class="col-4">
		<?= lang::uf('last-update') ?> : <span id="last-backups-update"></span>
		<button type="button" class="btn btn-primary btn-sm bi-arrow-repeat" onclick="backuppc.update_backups_list()"></button>
	</div>
	<div class="col-2">
		<button type="button" class="btn btn-success btn-sm" onclick="backuppc.new_backup()"><?= lang::uf('new-account') ?></button>
	</div>
	<div class="col text-end">
		<span id="backups-total"></span> /
		<span id="backups-running"></span> /
		<span id="backups-not-found"></span> /
		<span id="backups-over-quota"></span> /
		<span id="backups-fail"></span> /
		<span id="backups-unplug"></span> /
		<span id="backups-disabled"></span>
	</div>
</div>
<div class="scrollable">
	<table class="table table-hover">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th class="cell-center"><?= lang::uf('backup-id') ?></th>
				<th class="cell-center"><?= lang::uf('system') ?></th>
				<th class="cell-login"><?= lang::uf('user-id') ?></th>
				<th class="cell-login"><?= lang::uf('ssh-user') ?></th>
				<th class="cell-center"><?= lang::uf('backup-reason') ?></th>
				<th class="cell-center"><?= lang::uf('backup-date') ?></th>
				<th class="cell-count"><?= lang::uf('backup-fails') ?></th>
				<th class="ip-address">IP</th>
				<th class="cell-check">ping</th>
				<th class="cell-check">TCP</th>
				<th class="cell-check">SSH</th>
				<th class="cell-center">Rsync</th>
			</tr>
		</thead>
		<tbody id="admin-backups-list"></tbody>
	</table>
</div>
