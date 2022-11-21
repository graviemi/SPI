<?php use backup\lang ?><div class="scrollable">
<div class="bi-files top-bar">source : <span id="backup-share"> </span></div>
<table class="table table-hover">
	<thead>
		<tr>
			<th class="one-button">
				<button type="button" class="btn btn-primary btn-sm bi-cart-x" title="<?= lang::_('empty_cart') ?>" onclick="backuppc.empty_cart()"></button>
			</th>
			<th class="catalog-name"><?= lang::uf('name') ?></th>
			<th class="catalog-size"><?= lang::uf('size') ?></th>
			<th class="catalog-date"><?= lang::uf('date') ?></th>
		</tr>
	</thead>
	<tbody id="backup-cart"></tbody>
</table>						
<div>
	<button id="backup-create-zip" type="button" class="btn btn-primary btn-sm" disabled="" onclick="backuppc.create_zip()"><?= lang::uf('create-zip') ?></button>
<!--	<button id="backup-replace-files" type="button" class="btn btn-secondary btn-sm" disabled="" onclick="backuppc.replace_files()">remettre en place</button>-->
</div>
<div class="bi-file-zip top-bar"><?= lang::uf('archives') ?> : </div>
<table class="table table-hover">
	<thead>
		<tr>
			<th class="one-button"></th>
			<th class="catalog-name"><?= lang::uf('name') ?></th>
			<th class="catalog-size"><?= lang::uf('size') ?></th>
			<th class="catalog-date"><?= lang::uf('date') ?></th>
		</tr>
	</thead>
	<tbody id="backup-archives"></tbody>
</table>
</div>