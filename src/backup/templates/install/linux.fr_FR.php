<div class="row" style="display: none" id="Lin">
	<div class="col">
		<h3 class="border-bottom">Installation Linux</h3>
		<p>Phase 1 : installation des logiciels nécessaires.</p> 
		<ol>
			<li>Installer et activer le serveur OpenSSH.</li>
			<li>Vérifiez que le port 22 n'est pas bloqué par le pare-feu.</li>
			<li>Installer curl si nécessaire.</li>
		</ol>
		<p>Phase 2 : installation du compte utilisateur.</p>
		<ol>
			<li>Cliquer sur <a href="/install/linux-user" download="Backup-account-installation-linux.sh">le lien de téléchargement de "Backup-account-installation-linux.sh"</a> le programme d'installation du compte utilisateur.</li>
			<li>Ouvrir une fenêtre de terminal et exécuter le programme avec l'interpréteur "bash" (sans privilèges) : "bash Backup-account-installation-linux.sh"</li>
			<li>Si vous utilisez Firefox ajoutez le certificat "<?= $this['SERVER_NAME'] ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe). Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et cliquez sur "ouvrir". Validez un mot de passe vide. Redémarrez Firefox.</li>
		</ol>
	</div>
</div>
