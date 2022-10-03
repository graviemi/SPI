<?php

namespace backup;

?><div class="container">
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('cert_cn') ?> :</div>
		<div class="col"><span id='certificate-cn'><?= lang::uf('none') ?></span></div>
	</div>
	<div class="row">
		<div class="col h3 border-bottom"><?= lang::uf('account_status') ?></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('known_ip') ?> :</div>
		<div class="col"><span id="host-current-ip"><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('save_ip') ?> :</div>
		<div class="col"><span id="host-static-ip"><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('login') ?> :</div>
		<div class="col"><span id='host-user'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('backup') ?> :</div>
		<div class="col"><span id="can_save">impossible</span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('quota') ?> :</div>
		<div class="col"><span id='user-quota'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row">
		<div class="col h3 border-bottom"><?= lang::uf('bpc_status') ?></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('status') ?> :</div>
		<div class="col"><span id='backup-status'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('reason') ?> :</div>
		<div class="col"><span id='backup-reason'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('last_success') ?> :</div>
		<div class="col"><span id='lastGood'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('fails') ?> :</div>
		<div class="col"><span id='backup-dead-count'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('next_wake') ?> :</div>
		<div class="col"><span id='next-wakeup'><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row">
		<div class="col h3 border-bottom"><?= lang::uf('diagnostic') ?> <span id="status-ip"><?= lang::_('unknown') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('ping') ?> :</div>
		<div class="col"><span id='status-ping'><?= lang::uf('none') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('tcp22') ?> :</div>
		<div class="col"><span id='status-tcp'><?= lang::uf('failed') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold"><?= lang::uf('ssh') ?> :</div>
		<div class="col"><span id='status-ssh'><?= lang::uf('failed') ?></span></div>
	</div>
	<div class="row align-items-center">
		<div class="col text-end fw-bold">RSync :</div>
		<div class="col"><span id='status-rsync'><?= lang::_('missing') ?></span></div>
	</div>
</div>
