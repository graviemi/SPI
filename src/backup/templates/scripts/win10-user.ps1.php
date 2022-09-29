
$server_name = "<?= $this['SERVER_NAME'] ?>"
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$cookie = New-Object System.Net.Cookie 
$cookie.Name = "BackupPC_session"
$cookie.Value = "<?= $this['session_id'] ?>"
$cookie.Domain = $server_name
$session.Cookies.Add($cookie)

function UpdatePubKey {
	# Création du répertoire .ssh si nécessaire
	if (! (Test-Path -Path "$env:USERPROFILE\.ssh" )) {
    	New-Item -ItemType directory -Path "$env:USERPROFILE\.ssh"
	}
	$path = "$env:USERPROFILE\.ssh\authorized_keys"
	if (! (Test-Path $path -PathType leaf)) {
		Set-Content -Path $path -Value "" -NoNewLine
	}

	$key = ((Invoke-WebRequest -UseBasicParsing -Uri "https://$server_name/pubkey").Content).Trim(" `t`n`r")

	if (! (Select-String -Path $path -Pattern $key -SimpleMatch -Quiet -Encoding Ascii)) {
		Add-Content -Path $path -Value ($key+"`n") -NoNewLine -Encoding Ascii
	}
}

function RecordHost {
	$body = "{""system"":""win10"",""username"":""$env:USERNAME"",""hostname"":""$env:COMPUTERNAME""}"
	$r = Invoke-WebRequest -UseBasicParsing -Method PUT -WebSession $session -Body $body -Uri https://$server_name/record
}

function SignCert {
	# Génération d'une clé
	C:\cygwin\bin\openssl genrsa -out $PSScriptRoot\key.pem 2048
	if (! $?) {
		throw "échec de création de la clé privée utilisateur."
	}
	# Génération d'une requête de signature
	$CN = "<?= $this['X509_ID_PREFIX'] ?>/CN=<?= $this['username'] ?>_"+$env:COMPUTERNAME
	C:\cygwin\bin\openssl req -new -key $PSScriptRoot\key.pem -subj $CN -out $PSScriptRoot\csr.pem
	if (! $?) {
		throw "échec de création de la requête de signature utilisateur."
	}
	Invoke-WebRequest -UseBasicParsing -Method PUT -WebSession $session -InFile "$PSScriptRoot\csr.pem" -OutFile "$PSScriptRoot\crt.pem" -Uri "https://$server_name/sign"
	Remove-Item -Path "$PSScriptRoot\csr.pem"
	C:\cygwin\bin\openssl pkcs12 -export -in $PSScriptRoot\crt.pem -inkey $PSScriptRoot\key.pem -out $PSScriptRoot\$server_name.pfx -nodes -passout pass:
	if (! $?) {
		throw "échec de l'export du certificat et de la clé au format PKCS12."
	}
	Import-PfxCertificate -FilePath $PSScriptRoot\$server_name.pfx -CertStoreLocation Cert:\CurrentUser\My
	Remove-Item -Path "$PSScriptRoot\crt.pem"
	Remove-Item -Path "$PSScriptRoot\key.pem"
}

# Ajout de la variable d'environnement définissant le répertoire de base cygwin
[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","C:\cygwin", [System.EnvironmentVariableTarget]::User)

# Mise à jour du chemin de recherche des exécutables PATH
if ($env:path.split(";") | where { $_ -eq "C:\cygwin\bin" }) {
	echo "Chemin d'exécution cygwin déjà présent."
}
else {
	[System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin\bin", [System.EnvironmentVariableTarget]::User)
}

UpdatePubKey
RecordHost
SignCert
