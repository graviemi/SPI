
$server_name = "<?= $this['SERVER_NAME'] ?>"
$ticket = "<?= $this['ticket'] ?>"

function Get($uri) {
	try {
		return (Invoke-WebRequest -UseBasicParsing -Uri "$uri").Content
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
		Invoke-WebRequest -Method PUT -InFile "$in_file" -OutFile "$out_file" -Uri "$url"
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

	$key = (Get "https://$server_name/pubkey").Trim(" `t`n`r")

	if (! (Select-String -Path $path -Pattern $key -SimpleMatch -Quiet -Encoding Ascii)) {
		Add-Content -Path $path -Value ($key+"`n") -NoNewLine -Encoding Ascii
	}
}

function RecordHost {
	$body = "{""system"":""win10"",""user"":""$env:USERNAME"",""host"":""$env:COMPUTERNAME""}"
	Invoke-WebRequest -Method PUT -Body $body -Uri https://$server_name/record:$ticket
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
	Put "https://$server_name/sign:$ticket" "$env:USERPROFILE\csr.pem" "$env:USERPROFILE\crt.pem"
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
