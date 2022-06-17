<div class="row" style="display: none" id="Win">
	<div class="col">
		<h3 class="border-bottom">Installation Windows 10</h3>
		<p>Phase 1 : installation machine. Une seule fois par machine. (<span class='bi-exclamation-triangle'> droits administrateur nécessaires</span>)</p> 
		<ol>
			<li>Cliquer sur <a href="/install/win10-host" download="Installation-sauvegarde-machine-windows10.ps1">le lien de téléchargement de "Installation-sauvegarde-machine-windows10.ps1"</a> le programme d'installation de la machine Windows 10.</li>
			<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
			<li>Faites un clique droit et choisissez "Exécuter avec PowerShell".</li>
			<li>Choisissez un compte administrateur et connectez-vous.</li>
		</ol>
		<p>Phase 2 : installation du compte utilisateur.</p>
		<ol>
			<li>Cliquer sur <a href="/install/win10-user" download="Backup-account-installation-windows10.ps1">le lien de téléchargement de "Backup-account-installation-windows10.ps1"</a> le programme d'installation du compte utilisateur.</li>
			<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
			<li>Faites un clique droit et choisissez "Exécuter avec PowerShell" (le programme vous est dédié et doit être exécuté dans le 10 minutes suivant son téléchargement).</li>
			<li>Si vous utilisez Firefox ajoutez le certificat "<?= $this['SERVER_NAME'] ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe). Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et cliquez sur "ouvrir". Validez un mot de passe vide. Redémarrez Firefox.</li>
		</ol>
	</div>
</div>
