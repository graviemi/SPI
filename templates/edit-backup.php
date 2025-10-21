<?php

namespace backup;

?><div class="scrollable p-4">
	<div class="row align-items-center p-1">
		<label for="edit-name" class="col-2 text-end fw-bold"><?= lang::uf('name') ?> :</label>
		<div class="col-2">
			<input type="text" class="form-control" name="name" readonly="">
		</div>
		<label for="edit-ssh-user" class="col-1 text-end fw-bold"><?= lang::uf('ssh-user') ?> :</label>
		<div class="col-3">
			<input type="text" class="form-control" name="ssh_user">
		</div>
		<label for="ed_system" class="col-1 text-end fw-bold"><?= lang::uf('system') ?> :</label>
		<div class="col-3">
			<input type="text" class="form-control" name="system" id="ed_system">
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="edit-ssh-key" class="col-2 text-end fw-bold"><?= lang::uf('host-ssh-key') ?> :</label>
		<div class="col">
			<input type="text" class="form-control" name="ssh_key" id="ssh_key">
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="ips" class="col-2 text-end fw-bold"><?= lang::uf('ips') ?> :</label>
		<div class="col-2">
			<textarea class="form-control" rows="2" name="ips"></textarea>
		</div>
		<label for="edit-comment" class="col-1 text-end fw-bold"><?= lang::uf('comment') ?> :</label>
		<div class="col-7">
			<textarea class="form-control" rows="2" name="comment"></textarea>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="saved-paths" class="col-2 text-end fw-bold"><?= lang::uf('saved_paths') ?> :</label>
		<div class="col-5">
			<textarea class="form-control" rows="3" name="saved" aria-describedby="saved-path"></textarea>
		</div>
		<label for="excluded-paths" class="col-1 text-end fw-bold"><?= lang::uf('excluded_paths') ?> :</label>
		<div class="col-4">
			<textarea class="form-control" rows="3" name="excluded" aria-describedby="excluded-paths"></textarea>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<label for="rsync_path" class="col-2 text-end fw-bold"><?= lang::uf('rsync_path') ?> :</label>
		<div class="col">
			<input type="text" class="form-control" name="rsync_path">
		</div>
	</div>
	<div class="row align-items-center p-1">
		<div class="col-3 text-end">
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.close_tab(this)"><?= lang::uf('close') ?></button>
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.save_backup(this)"><?= lang::uf('save') ?></button>
		</div>
		<div class="col-6">
			<button type="button" class="btn btn-primary btn-sm" onclick="backuppc.in_depth_diagnose(this)"><?= lang::uf('in-depth-analysis') ?></button>
			<button type="button" class="btn btn-primary btn-sm" name="verboseDump" onclick="backuppc.verboseDump(this)"><?= lang::uf('verbose-dump') ?></button>
			<button type="button" class="btn btn-warning btn-sm" onclick="backuppc.update_hostkey(this)"><?= lang::uf('update-host-key') ?></button>
		</div>
		<div class="col-2">
			<div class="form-check form-check-inline form-switch">
				<input class="form-check-input" type="checkbox" role="switch" name="BackupsDisable" id="enable-disable">
  				<label class="form-check-label" for="enable-disable"><?= lang::uf('backup-disable') ?></label>
			</div>
		</div>
		<div class="col-1">
			<button type="button" class="btn btn-danger btn-sm" onclick="backuppc.destroy_backup(this)"><?= lang::uf('backup-destroy') ?></button>
		</div>
	</div>
	<div class="row align-items-center p-1">
		<div class="col-2 text-end fw-bold"><?= lang::uf('log') ?> :</div>
		<div class="col">
			<div class="console"></div>
		</div>
	</div>
</div>