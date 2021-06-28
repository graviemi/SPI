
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
	openssl genrsa -out $env:USERPROFILE\key.pem 2048
	if (! $?) {
		throw "échec de création de la clé privée utilisateur."
	}
	# Génération d'une requête de signature
	$CN = "<?= $this['X509_ID_PREFIX'] ?>/CN="+$env:USERNAME+"_"+$env:COMPUTERNAME
	openssl req -new -key $env:USERPROFILE\key.pem -subj $CN -out $env:USERPROFILE\csr.pem
	if (! $?) {
		throw "échec de création de la requête de signature utilisateur."
	}
	Invoke-WebRequest -UseBasicParsing -Method PUT -WebSession $session -InFile "$env:USERPROFILE\csr.pem" -OutFile "$env:USERPROFILE\crt.pem" -Uri "https://$server_name/sign"
	Remove-Item -Path "$env:USERPROFILE\csr.pem"
	openssl pkcs12 -export -in $env:USERPROFILE\crt.pem -inkey $env:USERPROFILE\key.pem -out $env:USERPROFILE\backup.pfx -nodes -passout pass:
	if (! $?) {
		throw "échec de l'export du certificat et de la clé au format PKCS12."
	}
	Remove-Item -Path "$env:USERPROFILE\crt.pem"
	Remove-Item -Path "$env:USERPROFILE\key.pem"
	Import-PfxCertificate -FilePath $env:USERPROFILE\backup.pfx -CertStoreLocation Cert:\CurrentUser\My
}

UpdatePubKey
RecordHost
SignCert
