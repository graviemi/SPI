
#-----------------------------
# OpenSSH server installation
#-----------------------------

# powershell path
$backup_addr = "192.168.122.1"
$ps_path = "C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe"
$openssh_name = "OpenSSH.Server~~~~0.0.1.0"

# Installation du serveur OpenSSH windows
if ((Get-WindowsCapability -Online -Name $openssh_name).State -ne "installed") {
	Add-WindowsCapability -Online -Name $openssh_name
	Start-Service sshd
	# OPTIONAL but recommended:
	Set-Service -Name sshd -StartupType 'Automatic'
	# Confirm the Firewall rule is configured. It should be created automatically by setup.
	Get-NetFirewallRule -Name *ssh*
	# There should be a firewall rule named "OpenSSH-Server-In-TCP", which should be enabled
	# If the firewall does not exist, create one
	New-NetFirewallRule -Name sshd -DisplayName 'OpenSSH Server (sshd)' -Enabled True -Direction Inbound -Protocol TCP -Action Allow -LocalPort 22
}
else {
	echo "Server OpenSSH déjà installé."
}

# Définir powershell come shell par défaut pour les sessions SSH
New-ItemProperty -Path "HKLM:\SOFTWARE\OpenSSH" -Name DefaultShell -Value $ps_path -PropertyType String -Force

#-----------------------------
# rsync installation
#-----------------------------

# current script directory
$scriptdir = Split-Path $script:MyInvocation.MyCommand.Path

# cygwin minimal installation for rsync
& $scriptdir\cygwin\setup-x86_64.exe -L -l $scriptdir\cygwin\packages -d -n -N -R c:\cygwin64 -P "rsync,curl,openssl" -q

# enable ping response for backuppc
netsh advfirewall firewall add rule name="ICMP" protocol=icmpv4:8,any dir=in action=allow

#$A = New-ScheduledTaskAction -Execute "Invoke-WebRequest -UseBasicParsing -Uri http://$backup_addr/ping:$env:computername"
#$T = New-ScheduledTaskTrigger -AtLogon
#$P = New-ScheduledTaskPrincipal "$env:computername\Administrator"
#$S = New-ScheduledTaskSettingsSet
#$D = New-ScheduledTask -Action $A -Principal $P -Trigger $T -Settings $S
#Register-ScheduledTask T1 -InputObject $D
