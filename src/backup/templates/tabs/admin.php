<?php use backup\lang ?>
<ul class="nav nav-tabs" id="manage-backups" role="tablist">
<?php

$tabs = [
	['backups','backups',true,'bi-archive'],
	['ip-addr','ip-addr',false,'bi-at'],
	['users','users',false,'bi-people']
];

foreach ($tabs as $tab)
	printf('<li class="nav-item">
		<button class="nav-link %s%s" id="%s-tab" data-bs-toggle="tab" data-bs-target="#%s" type="button" role="tab" aria-controls="%s" aria-selected="%s"> %s</button>
		</li>'.PHP_EOL,$tab[3],($tab[2])?' active':'',$tab[0],$tab[0],$tab[0],($tab[2])?'true':'false',lang::uf($tab[1]));

?>
</ul>
<div id="manage-backups-content" class="tab-content flex-container">
<?php

foreach ($tabs as $tab)
{
	printf('<div class="tab-pane fade flex-container%s" id="%s" role="tabpanel" aria-labelledby="%s-tab">'.PHP_EOL,($tab[2])?' show active':'',$tab[0],$tab[0]);
	require __DIR__.'/admin/'.$tab[0].'.php';
	echo '</div>';
}

?>
</div>