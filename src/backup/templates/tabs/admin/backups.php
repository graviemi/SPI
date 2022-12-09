<?php

namespace backup;

?><div class="top-bar">
	<?= lang::uf('last-update') ?> : <span id="last-backups-update"></span>
	<button type="button" class="btn btn-primary btn-sm bi-arrow-repeat" onclick="backuppc.update_backups_list()"></button>
</div>
<div class="scrollable">
	<table class="table table-hover">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th class="cell-center"><?= lang::uf('backup-id') ?></th>
				<th class="cell-login"><?= lang::uf('user-id') ?></th>
				<th class="cell-login"><?= lang::uf('ssh-user') ?></th>
				<th class="cell-center"><?= lang::uf('backup-reason') ?></th>
				<th class="cell-center"><?= lang::uf('backup-date') ?></th>
				<th class="cell-count"><?= lang::uf('backup-fails') ?></th>
				<th class="cell-center">IP</th>
				<th class="cell-center">ping</th>
				<th class="cell-center">TCP</th>
				<th class="cell-center">SSH</th>
				<th class="cell-center">Rsync</th>
			</tr>
		</thead>
		<tbody id="admin-backups-list"></tbody>
	</table>
</div>
