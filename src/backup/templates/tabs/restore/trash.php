<?php use backup\lang ?><div class="scrollable">
<table class="table table-hover">
	<thead>
		<tr>
			<th class="one-button"></th>
			<th class="backup-number"><?= lang::uf('backup-num') ?></th>
			<th class="catalog-name"><?= lang::uf('backup-dir') ?></th>
			<th class="catalog-name"><?= lang::uf('name') ?></th>
		</tr>
	</thead>
	<tbody id="backup-delete-queue"></tbody>
</table>
<div>
	<button id="empty-trash" type="button" class="btn btn-danger btn-sm" disabled="" onclick="backuppc.empty_trash()"><?= lang::uf('empty-trash') ?></button>
</div>
</div>