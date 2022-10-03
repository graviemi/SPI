<?php use backup\lang ?>
<div class="container-fluid">
	<div class="row">
		<div class="col">
			<div class="bi-signpost-split"><span id="cwd"></span></div>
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
	</div>
</div>
