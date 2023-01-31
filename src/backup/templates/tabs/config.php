<?php

namespace backup;

?><div class="container">
	<label for="saved-paths" class="form-label"><?= lang::uf('saved_paths') ?> (<?= lang::uf('one_per_line') ?>) :</label>
	<div class="input-group">
		<textarea class="form-control" rows="3" id="saved-paths" aria-describedby="saved-path"></textarea>
	</div>
	<label for="excluded-paths" class="form-label"><?= lang::uf('excluded_paths') ?> (<?= lang::uf('one_per_line') ?>) :</label>
	<div class="input-group">
		<textarea class="form-control" rows="3" id="excluded-paths" aria-describedby="excluded-paths"></textarea>
	</div>
	<div>
		<ul><?php

$ex = lang::uf('example');
foreach (lang::get('exclude_help') as $help)
	printf('<li>%s<br>%s : <strong>%s</strong> (<i>%s</i>)</li>',$help[0],$ex,$help[1],$help[2]);

	?></ul>
	</div>
	<div class="input-group">
		<button id="apply-config" type="button" class="btn btn-primary" onclick="backuppc.write_config()"><?= lang::uf('apply_config') ?></button>
	</div>
</div>
