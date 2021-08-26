$server_name = "<?= $this['SERVER_NAME'] ?>"
$ps_path = "C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe"

$code = {
	# Installation OpenSSH
	param($addr)
	$capability = Get-WindowsCapability -Online -Name "OpenSSH.Server*"
	if ($capability.State -ne "installed") {
		Add-WindowsCapability -Online -Name $capability.Name
		Set-Content -Path C:\ProgramData\ssh\sshd_config -Value "#PasswordAuthentication no
AuthorizedKeysFile .ssh/authorized_keys
Subsystem sftp sftp-server.exe"
		Start-Service sshd
		Set-Service -Name sshd -StartupType Automatic
		Get-NetFirewallRule -Name *ssh*
		New-NetFirewallRule -Name sshd -DisplayName "OpenSSH Server (sshd)" -Enabled True -Direction Inbound -Protocol TCP -Action Allow -LocalPort 22
		New-ItemProperty -Path "HKLM:\SOFTWARE\OpenSSH" -Name DefaultShell -Value $ps_path -PropertyType String -Force
	}
	else {
		echo "Server OpenSSH déjà installé."
	}

	# Installation cygwin
	if(Test-Path C:\cygwin) {
		Remove-Item C:\cygwin -Recurse -Force
	}

	New-Item -ItemType "directory" -Path "c:\cygwin"
	if ([System.Environment]::Is64BitOperatingSystem) {
		Invoke-WebRequest -OutFile "c:\cygwin\cygwin-setup.exe" -Uri "https://$addr/public/cygwin/setup-x86_64.exe"
	} else {
		Invoke-WebRequest -OutFile "c:\cygwin\cygwin-setup.exe" -Uri "https://$addr/public/cygwin/setup-x86.exe"
	}

	& c:\cygwin\cygwin-setup.exe -nOqYu -s "https://ftp.snt.utwente.nl/pub/software/cygwin/" -R "C:\cygwin" -P rsync -P openssl

	# Ajout de la variable d'environnement définissant le répertoire de base cygwin
	[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","C:\cygwin","Machine")
	$env:CYGWIN_HOME = "C:\cygwin"

	# Mise à jour du chemin de recherche des exécutables PATH
	if ($env:path.split(";") | where { $_ -eq "C:\cygwin\bin" }) {
		echo "Chemin d'exécution cygwin déjà présent."
	}
	else {
		[System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin\bin", "Machine")
		$env:Path += ";C:\cygwin\bin"
	}

	# Autorisation de la response au ping pour backuppc
	netsh advfirewall firewall add rule name="ICMP" protocol=icmpv4:8,any dir=in action=allow
}

Start-Process "powershell.exe" -Verb Runas -Wait -ArgumentList "-Command & { $($code -replace '"', '\"') } -addr $server_name"
