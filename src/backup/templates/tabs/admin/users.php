<?php

namespace backup;

?><div class="top-bar">
	<?= lang::uf('last-update') ?> : <span id="last-users-update"></span>
	<button type="button" class="btn btn-primary btn-sm bi-arrow-repeat" onclick="backuppc.update_users_list()"></button>
</div>
<div class="scrollable">
	<table class="table table-hover">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th><?= lang::uf('user-id') ?></th>
				<th class="catalog-size"><?= lang::uf('used-quota') ?></th>
				<th class="catalog-size"><?= lang::uf('max-quota') ?></th>
				<th class="catalog-date"><?= lang::uf('last-reminder') ?></th>
			</tr>
		</thead>
		<tbody id="admin-users-list"></tbody>
	</table>
</div>