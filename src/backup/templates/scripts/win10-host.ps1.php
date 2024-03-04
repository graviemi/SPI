$code = {
	# Installation OpenSSH
	$capability = Get-WindowsCapability -Online -Name "OpenSSH.Server*"
	if ($capability.State -ne "installed") {
		Set-ItemProperty -Path HKLM:SOFTWARE\Policies\Microsoft\Windows\WindowsUpdate\AU -Name UseWUServer -Value 0
		Restart-Service -Name wuauserv -Force
		Add-WindowsCapability -Online -Name $capability.Name
		Set-ItemProperty -Path HKLM:SOFTWARE\Policies\Microsoft\Windows\WindowsUpdate\AU -Name UseWUServer -Value 1
		Restart-Service -Name wuauserv -Force
		Set-Content -Path C:\ProgramData\ssh\sshd_config -Value "PasswordAuthentication no
AuthorizedKeysFile .ssh/authorized_keys
Subsystem sftp sftp-server.exe
TCPKeepAlive yes
ClientAliveInterval 60"
		Start-Service sshd
		Set-Service -Name sshd -StartupType Automatic
		Get-NetFirewallRule -Name *ssh*
		New-NetFirewallRule -Name sshd -DisplayName "OpenSSH Server (sshd)" -Enabled True -Direction Inbound -Protocol TCP -Action Allow -LocalPort 22
		New-ItemProperty -Path "HKLM:\SOFTWARE\OpenSSH" -Name DefaultShell -Value "C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe" -PropertyType String -Force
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
		Invoke-WebRequest -OutFile "c:\cygwin\cygwin-setup.exe" -Uri "https://<?= $this['SERVER_NAME'] ?>/public/cygwin/setup-x86_64.exe"
	} else {
		Invoke-WebRequest -OutFile "c:\cygwin\cygwin-setup.exe" -Uri "https://<?= $this['SERVER_NAME'] ?>/public/cygwin/setup-x86.exe"
	}

	& c:\cygwin\cygwin-setup.exe -nOqYu -s "https://ftp.snt.utwente.nl/pub/software/cygwin/" -R "C:\cygwin" -P rsync

	# Autorisation de la response au ping pour backuppc
	netsh advfirewall firewall add rule name="ICMP" protocol=icmpv4:8,any dir=in action=allow
}

Start-Process "powershell.exe" -Verb Runas -Wait -ArgumentList "-Command & { $($code -replace '"', '\"') }"

echo "<?= $this['end_message'] ?>"
pause