<div class="row" style="display: none" id="Win">
	<div class="col">
		<h3 class="border-bottom">Windows 10 installation</h3>
		<p>Step 1 : Host installation. (One time per host). (<span class='bi-exclamation-triangle'> administrator credential needed</span>)</p> 
		<ol>
			<li>Download <a href="/install/win10-host" download="Backup-host-installation-windows10.ps1">"Backup-host-installation-windows10.ps1"</a> the Windows 10 host installation script.</li>
			<li>Use explorer to find the script in the download folder.</li>
			<li>Right clic on the script name and choose "Run with PowerShell".</li>
			<li>Choose an administrator account and login.</li>
			<li>Wait for the end of the installation.</li>
		</ol>
		<p>Step 2 : Backuped account installation.</p>
		<ol>
			<li>Download <a href="/install/win10-user" download="Backup-account-installation-windows10.ps1">"Backup-account-installation-windows10.ps1"</a> the account installation script.</li>
			<li>A l'aide de l'explorateur localisez le programme dans le dossier de téléchargement.</li>
			<li>Right clic on the script name and choose "Run with PowerShell".</li>
			<li><?= $this['warning'] ?></li>
		</ol>
	</div>
</div>
