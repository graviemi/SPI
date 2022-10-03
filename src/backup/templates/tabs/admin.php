<?php

namespace backup;

?><div class="container-fluid">
	<div class="row">
		<div class="col" style="padding:2px">
			<button id="check-backup" type="button" class="btn btn-primary" onclick="backuppc.check_backup()"><?= lang::uf('check-backup') ?></button>
			<button id="check-access" type="button" class="btn btn-primary" onclick="backuppc.check_access()"><?= lang::uf('check-access') ?></button>
			<button id="check-quota" type="button" class="btn btn-primary" onclick="backuppc.check_quota()"><?= lang::uf('check-quota') ?></button>
		</div>
	</div>
	<div class="row">
		<table class="table table-striped">
			<thead id="admin-console-head"></thead>
			<tbody id="admin-console-body"></tbody>
		</table>
	</div>
</div>
