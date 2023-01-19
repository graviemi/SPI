<?php

namespace backup;

?><div class="scrollable p-4">
	<div class="row align-items-center p-1">
		<label for="user-id" class="col-3 text-end fw-bold"><?= lang::uf('user-id') ?> :</label>
		<input type="text" class="col form-control" name="user_id" readonly="">
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-name" class="col-3 text-end fw-bold"><?= lang::uf('name') ?> :</label>
		<input type="text" class="col form-control" name="name" readonly="">
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-ssh-user" class="col-3 text-end fw-bold"><?= lang::uf('ssh-user') ?> :</label>
		<input type="text" class="col form-control" name="ssh_user">
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-ssh-key" class="col-3 text-end fw-bold"><?= lang::uf('host-ssh-key') ?> :</label>
		<input type="text" class="col form-control" name="ssh_key">
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-comment" class="col-3 text-end fw-bold"><?= lang::uf('ips') ?> :</label>
		<textarea class="col form-control" rows="2" name="ips"></textarea>
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-comment" class="col-3 text-end fw-bold"><?= lang::uf('comment') ?> :</label>
		<input type="text" class="col form-control" name="comment">
	</div>
	<div class="row align-items-center p-1">
		<label for="saved-paths" class="col-3 text-end fw-bold"><?= lang::uf('saved_paths') ?> :</label>
		<textarea class="col form-control" rows="2" name="saved" aria-describedby="saved-path"></textarea>
	</div>
	<div class="row align-items-center p-1">
		<label for="excluded-paths" class="col-3 text-end fw-bold"><?= lang::uf('excluded_paths') ?> :</label>
		<textarea class="col form-control" rows="3" name="excluded" aria-describedby="excluded-paths"></textarea>
	</div>
	<div class="row align-items-center p-1">
		<div class="col-3 text-end">
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.close_tab(this)"><?= lang::uf('close') ?></button>
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.save_backup(this)"><?= lang::uf('save') ?></button>
		</div>
		<div class="col">
			<button type="button" class="btn btn-primary btn-sm" disabled="" onclick="backuppc.verify_ssh_key(this)"><?= lang::uf('verify-ssh-key') ?></button>
			<button type="button" class="btn btn-primary btn-sm" data-bs-target="#console_window" data-bs-toggle="modal" onclick="backuppc.in_depth_diagnose(this)"><?= lang::uf('in-depth-analysis') ?></button>
			<button type="button" class="btn btn-warning btn-sm" disabled="" onclick="backuppc.disable_backup(this)"><?= lang::uf('backup-disable') ?></button>
			<button type="button" class="btn btn-danger btn-sm" onclick="backuppc.destroy_backup(this)"><?= lang::uf('backup-destroy') ?></button>
		</div>
	</div>
</div>