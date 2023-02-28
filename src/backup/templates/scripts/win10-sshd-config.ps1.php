$code = {
	Set-Content -Path C:\ProgramData\ssh\sshd_config -Value "PasswordAuthentication no
AuthorizedKeysFile .ssh/authorized_keys
Subsystem sftp sftp-server.exe
TCPKeepAlive yes
ClientAliveInterval 60"
	Restart-Service sshd
	Set-Service -Name sshd -StartupType Automatic
	Get-NetFirewallRule -Name *ssh*
	New-NetFirewallRule -Name sshd -DisplayName "OpenSSH Server (sshd)" -Enabled True -Direction Inbound -Protocol TCP -Action Allow -LocalPort 22
	New-ItemProperty -Path "HKLM:\SOFTWARE\OpenSSH" -Name DefaultShell -Value "C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe" -PropertyType String -Force
	netsh advfirewall firewall add rule name="ICMP" protocol=icmpv4:8,any dir=in action=allow
}

Start-Process "powershell.exe" -Verb Runas -Wait -ArgumentList "-Command & { $($code -replace '"', '\"') }"

echo "OK"
pause