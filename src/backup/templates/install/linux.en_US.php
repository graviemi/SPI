<div class="row" style="display: none" id="Lin">
	<div class="col">
		<h3 class="border-bottom">Linux installation</h3>
		<p>Step 1 : install necessary softwares.</p> 
		<ol>
			<li>Install and activate OpenSSH server.</li>
			<li>Verify ping and TCP connection on port 22 are not blocked by the firewall.</li>
			<li>Install curl if needed.</li>
		</ol>
		<p>Step 2 : User account installation.</p>
		<ol>
			<li>Download <a href="/install/linux-user" download="Backup-account-installation-macos.sh">"Backup-account-installation-macos.sh"</a> the install script.</li>
			<li>Open a terminal window and launch the script with "bash" (without privileges) : "bash Backup-account-installation-linux.sh"</li>
			<li>If you use Firefox you must add the certificate "<?= $this['SERVER_NAME'] ?>" created in the same directory as the script (with empty password). To do this go to "Settings", "Privacy & Security". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et cliquez sur "ouvrir". Validez un mot de passe vide. Redémarrez Firefox.</li>
		</ol>
	</div>
</div>
