
function Get($uri) {
	try {
		return (Invoke-WebRequest -UseBasicParsing -Certificate (Get-PfxCertificate "$PSScriptRoot\admin.p12") -Uri "$uri").Content
	}
	catch {
		$result = $_.Exception.Response.GetResponseStream()
		$reader = New-Object System.IO.StreamReader($result)
		$reader.BaseStream.Position = 0
		$reader.DiscardBufferedData()
		throw $reader.ReadToEnd()
	}
}

function Put($url,$in_file,$out_file) {
	try {
		Invoke-WebRequest -Method PUT -InFile "$in_file" -OutFile "$out_file" -Certificate (Get-PfxCertificate "$PSScriptRoot\admin.p12") -Uri "$url"
	}
	catch {
		$result = $_.Exception.Response.GetResponseStream()
		$reader = New-Object System.IO.StreamReader($result)
		$reader.BaseStream.Position = 0
		$reader.DiscardBufferedData()
		throw $reader.ReadToEnd()
	}
}

function UpdatePubKey {
	# Création du répertoire .ssh si nécessaire
	if (! (Test-Path -Path "$env:USERPROFILE\.ssh" )) {
    	New-Item -ItemType directory -Path "$env:USERPROFILE\.ssh"
	}
	$path = "$env:USERPROFILE\.ssh\authorized_keys"
	if (! (Test-Path $path -PathType leaf)) {
		Set-Content -Path $path -Value "" -NoNewLine
	}

	$key = (Get "https://$backup_addr/pubkey").Trim(" `t`n`r")

	if (! (Select-String -Path $path -Pattern $key -SimpleMatch -Quiet -Encoding Ascii)) {
		Add-Content -Path $path -Value ($key+"`n") -NoNewLine -Encoding Ascii
	}
}

function RecordHost {
	Get "https://$backup_addr/record:win10_$env:USERNAME@$env:COMPUTERNAME"
}

function SignCert {
	# Génération d'une clé
	openssl genrsa -out $env:USERPROFILE\key.pem 2048
	if (! $?) {
		throw "échec de création de la clé privée utilisateur."
	}
	# Génération d'une requête de signature
	$CN = $prefix_x509+"/CN="+$env:USERNAME.ToLower()+"_"+$env:COMPUTERNAME.ToLower()
	openssl req -new -key $env:USERPROFILE\key.pem -subj $CN -out $env:USERPROFILE\csr.pem
	if (! $?) {
		throw "échec de création de la requête de signature utilisateur."
	}
	Put "https://$backup_addr/sign" "$env:USERPROFILE\csr.pem" "$env:USERPROFILE\crt.pem"
#	Remove-Item -Path "$env:USERPROFILE\csr.pem"
	openssl pkcs12 -export -in $env:USERPROFILE\crt.pem -inkey $env:USERPROFILE\key.pem -out $env:USERPROFILE\backup.pfx -nodes -passout pass:
	if (! $?) {
		throw "échec de l'export du certificat et de la clé au format PKCS12."
	}
	Remove-Item -Path "$env:USERPROFILE\crt.pem"
	Remove-Item -Path "$env:USERPROFILE\key.pem"
	Import-PfxCertificate -FilePath $env:USERPROFILE\backup.pfx -CertStoreLocation Cert:\CurrentUser\My
}

function InstallBackup {
	$code = {
		param($root,$openssh_name)
		if ((Get-WindowsCapability -Online -Name $openssh_name).State -ne "installed") {
			Add-WindowsCapability -Online -Name $openssh_name
			Start-Service sshd
			Set-Service -Name sshd -StartupType 'Automatic'
			Get-NetFirewallRule -Name *ssh*
			New-NetFirewallRule -Name sshd -DisplayName 'OpenSSH Server (sshd)' -Enabled True -Direction Inbound -Protocol TCP -Action Allow -LocalPort 22
			New-ItemProperty -Path "HKLM:\SOFTWARE\OpenSSH" -Name DefaultShell -Value $ps_path -PropertyType String -Force
		}
		else {
			echo "Server OpenSSH déjà installé."
		}
		& $root\cygwin\setup-x86_64.exe -L -l $root\cygwin\packages -d -n -N -R c:\cygwin64 -P "rsync,openssl" -q
		# Autorisation de la response au ping pour backuppc
		netsh advfirewall firewall add rule name="ICMP" protocol=icmpv4:8,any dir=in action=allow
	}
	Start-Process "powershell.exe" -Verb Runas -Wait -ArgumentList "-Command & { $($code -replace '"', '\"') } -root $PSScriptRoot -openssh_name $openssh_name"

	# Ajout de la variable d'environnement définissant le répertoire de base cygwin
	[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","c:\cygwin64","User")
	$env:CYGWIN_HOME = "c:\cygwin64"
	
	# Mise à jour du chemin de recherche des exécutables PATH
	if ($env:path.split(";") | where { $_ -eq "C:\cygwin64\bin" }) {
	    echo "Chemin d'exécution cygwin déjà présent."
	}
	else {
	    [System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin64\bin", "User")
	    $env:Path += ";C:\cygwin64\bin"
	}
}