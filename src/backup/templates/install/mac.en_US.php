<div class="row" style="display: none" id="Mac">
	<div class="col">
		<h3 class="border-bottom">MacOS installation</h3>
		<p>Step 1 : Rsync Update. </p>
		<ol>
			<li> Install Homebrew if it isn't on the computer yet: /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)" </li>
			<li> Upadte Rsync using : brew install rsync </li>
			<li> Check Rsync version : rsync --version </li>
			<li> It has to be at least 3.X.X </li>
		</ol>
		<p>Step 2 : Activate sharing.</p> 
		<ol>
			<li>Open "System Preferences". </li>
			<li>Select "Sharing".</li>
			<li>Check "Remote Login".</li>
			<li>Select "Allow access for: All user" or verify that the backuped account is in "Only these users"</li>
			<li>WARNING: You have to give access to YOUR account and not the account named backuppc </li>
			<li>Check option "Allow full disk access for remote users" if it exist.</li>
		</ol>
		<p>Step 3 : user account installation.</p>
		<ol>
			<li>Download <a href="/install/macos-user" download="Backup-account-installation-macos.sh">"Backup-account-installation-macos.sh"</a> the install script.</li>
			<li>Open terminal, go to the "Download" directory and execute the script with "bash" (without privileges) : "bash Backup-account-installation-macos.sh"</li>
			<li>Enter your password to autorise MacOS "Keychain access" add.</li>
			<li>If you use Firefox you must add the certificate "<?= $this['SERVER_NAME'] ?>" created in the same directory as the script (with empty password). To do this go to "Settings", "Privacy & Security". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et clic "open". Validate an empty password. Restart Firefox.</li>
		</ol>
		<p>Step 4 : Rsync execution path must be customized on BackupPC configuration for this account.</p>
	</div>
</div>
