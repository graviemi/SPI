<?php

namespace backup;

?><div class="top-bar">
	<?= lang::uf('last-update') ?> : <span id="last-ip-addresses-update"></span>
	<button type="button" class="btn btn-primary btn-sm bi-arrow-repeat" onclick="backuppc.update_ip_addresses_list()"></button>
</div><div class="scrollable">
	<table class="table table-hover">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th><?= lang::uf('backup-id') ?></th>
				<th><?= lang::uf('ip-addr') ?></th>
				<th class="cell-count"><?= lang::uf('used') ?></th>
			</tr>
		</thead>
		<tbody id="admin-ip-addresses-list"></tbody>
	</table>
</div>