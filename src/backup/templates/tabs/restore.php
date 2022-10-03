<?php

namespace backup;

?><div class="container-fluid">
	<div class="row">
		<div class="col">
			<div class="bi-hdd h5 fw-bold"><?= lang::uf('existing_files') ?></div>
			<div class="bi-signpost-split"> <span id="cwd"></span></div>
			<div>
				<table style="" class="table table-hover" id="backup-browse">
					<thead>
						<tr>
							<th><?= lang::uf('name') ?></th>
							<th><?= lang::uf('size') ?></th>
							<th><?= lang::uf('date') ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="backup-catalog">
					</tbody>
				</table>
			</div>
		</div>
		<div class="col">
			<div class="bi-cart-check h5 fw-bold"><?= lang::uf('recover_files') ?><span id="backup-share"></span></div>
			<table class="table table-hover">
				<thead>
					<tr>
						<th>
							<button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" title="vider le panier" onclick="backuppc.empty_cart()"></button>
						</th>
						<th><?= lang::uf('name') ?></th>
						<th><?= lang::uf('size') ?></th>
						<th><?= lang::uf('date') ?></th>
					</tr>
				</thead>
				<tbody id="backup-cart">
				</tbody>
			</table>						
			<div class="py-4">
				<button id="backup-create-zip" type="button" class="btn btn-primary btn-sm" disabled="" onclick="backuppc.create_zip()">
					créer un zip
				</button>
<!--			<button id="backup-replace-files" type="button" class="btn btn-secondary btn-sm" disabled="" onclick="backuppc.replace_files()">remettre en place</button>-->
			</div>
			<div class="bi-file-zip h5 fw-bold"><?= lang::uf('archives') ?> : </div>
			<table class="table table-hover">
				<thead>
					<tr>
						<th></th>
						<th><?= lang::uf('name') ?></th>
						<th><?= lang::uf('size') ?></th>
						<th><?= lang::uf('date') ?></th>
					</tr>
				</thead>
				<tbody id="backup-archives">
				</tbody>
			</table>
			<div class="bi-trash h5 fw-bold"><?= lang::uf('delete-queue') ?> : </div>
			<table class="table table-hover">
				<thead>
					<tr>
						<th></th>
						<th><?= lang::uf('name') ?></th>
					</tr>
				</thead>
				<tbody id="backup-delete-queue">
				</tbody>
			</table>
		</div>
	</div>
</div>
