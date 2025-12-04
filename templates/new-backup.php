<?php

namespace backup;

?><div class="scrollable p-4">
	<div class="row align-items-center p-1">
		<label for="new-account-owner" class="col-1 text-end fw-bold"><?= lang::uf('owner') ?> :</label>
		<div class="col-2">
			<input type="text" placeholder="<?= lang::uf('owner-ph') ?>" class="form-control" id="new-account-owner" name="new-account-owner" onchange="backuppc.new_account_update_id()">
		</div>
		<label for="new-account-hostname" class="col-1 text-end fw-bold"><?= lang::uf('hostname') ?> :</label>
		<div class="col-2">
			<input type="text" class="form-control" id="new-account-hostname" name="new-account-hostname" onchange="backuppc.new_account_update_id()">
		</div>
		<label for="new-account-backup-id" class="col-1 text-end fw-bold"><?= lang::uf('backup-id') ?> :</label>
		<div class="col-3">
			<input type="text"  disabled="disabled" readonly="readonly" class="form-control" id="new-account-backup-id">
		</div>
		<label for="ed_system" class="col-1 text-end fw-bold"><?= lang::uf('system') ?> :</label>
		<div class="col-1">
			<select class="form-select" id="new-account-system" name="new-account-system">
				<option value="linux">Linux</option>
				<option value="macos">MacOS</option>
				<option value="windows">Windows</option>
			</select>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="new-account-ip" class="col-1 text-end fw-bold"><?= lang::uf('current-ip') ?> :</label>
		<div class="col-2">
			<input type="text" class="form-control" id="new-account-ip" name="new-account-ip">
		</div>
		<label for="new-account-ssh-user" class="col-1 text-end fw-bold"><?= lang::uf('ssh-user') ?> :</label>
		<div class="col-2">
			<input type="text" class="form-control" id="new-account-ssh-user" name="new-account-ssh-user">
		</div>
		<label for="new-account-ssh-key" class="col-1 text-end fw-bold"><?= lang::uf('host-ssh-key') ?> :</label>
		<div class="col-4">
			<input type="text" class="form-control" name="new-account-ssh-key" id="new-account-ssh-key">
		</div>
		<div class="col-1">
			<button type="button" class="btn btn-success btn-sm" onclick="backuppc.new_account_find_host_key()"><?= lang::uf('find') ?></button>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="new-account-ips" class="col-1 text-end fw-bold"><?= lang::uf('ips') ?> :</label>
		<div class="col-2">
			<textarea class="form-control" rows="3" id="new-account-ips" name="new-account-ips"></textarea>
		</div>
		<label for="new-account-saved-paths" class="col-2 text-end fw-bold"><?= lang::uf('saved_paths') ?> :</label>
		<div class="col-4">
			<textarea class="form-control" rows="3" id="new-account-saved-paths" name="new-account-saved-paths"></textarea>
		</div>
		<label for="new-account-exclusions" class="col-1 text-end fw-bold"><?= lang::uf('excluded_paths') ?> :</label>
		<div class="col-2">
			<textarea class="form-control" rows="3" id="new-account-exclusions" name="new-account-exclusions"></textarea>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="new-account-rsync-path" class="col-1 text-end fw-bold"><?= lang::uf('rsync_path') ?> :</label>
		<div class="col-11">
			<input type="text" class="form-control" id="new-account-rsync-path" name="new-account-rsync-path">
		</div>
	</div>
	<div class="row align-items-center p-1">
		<div class="col-5 text-end">
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.close_tab_new()"><?= lang::uf('close') ?></button>
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.new_account_record()"><?= lang::uf('add-account') ?></button>
		</div>
	</div>
</div>