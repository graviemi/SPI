<div class="row" style="display: none" id="Lin">
	<div class="col">
		<h3 class="border-bottom">Linux installation</h3>
		<p>Step 1 : install necessary softwares.</p> 
		<ol>
			<li>Install and activate OpenSSH server. (for example on debian : sudo apt-get install openssh-server)</li>
			<li>Verify ping and TCP connection on port 22 are not blocked by the firewall.</li>
			<li>Install curl if needed. (for example on debian : sudo apt-get install curl)</li>
		</ol>
		<p>Step 2 : User account installation.</p>
		<ol>
			<li>Download <a href="/install/linux-user" download="Backup-account-installation-linux.sh">"Backup-account-installation-linux.sh"</a> the install script.</li>
			<li>Open a terminal window and launch the script with "bash" (without privileges) : "bash Backup-account-installation-linux.sh"</li>
			<li>If you use Firefox you must add the certificate "<?= $this['SERVER_NAME'] ?>" created in the same directory as the script (with empty password). To do this go to "Settings", "Privacy & Security".
			Clic on the bottom button "certificates" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et clic "open". Validate an empty password. Restart Firefox.</li>
		</ol>
	</div>
</div>
