<?php use backup\lang ?><div class="top-bar"><a id="parent-directory" class="bi-arrow-bar-left" onclick="backuppc.update_catalog_from_this(this)"><?= lang::_('parent-dir') ?></a>
	| <span id="cwd" class="bi-signpost-split"></span></div>
<div id="backup-catalog-file-list" class="scrollable">
	<table class="table table-hover" id="backup-browse">
		<thead>
			<tr>
				<th class="catalog-command"></th>
				<th class="catalog-name"><?= lang::uf('name') ?></th>
				<th class="catalog-size"><?= lang::uf('size') ?></th>
				<th class="catalog-date"><?= lang::uf('date') ?></th>
			</tr>
		</thead>
		<tbody id="backup-catalog"></tbody>
	</table>
</div>