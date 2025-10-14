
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
	$rsync_path = Get-Command rsync
	$body = @{"system" = "windows"; "ssh_user" = $env:USERNAME; "hostname" = $env:COMPUTERNAME; "shares" = @($env:USERPROFILE); "rsync" = $rsync_path} | ConvertTo-Json
	$r = Invoke-WebRequest -UseBasicParsing -Method PUT -WebSession $session -Body $body -Uri https://$server_name/record
	if ($r.StatusCode -ne 200) {
		echo "Problème d'enregistrement du compte :"
		echo $body
	}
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
echo "<?= $this['end_message'] ?>"
pause