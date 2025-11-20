
$server_name = "<?= $this['SERVER_NAME'] ?>"
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$cookie = New-Object System.Net.Cookie 
$cookie.Name = "BackupPC_session"
$cookie.Value = "<?= $this['session_id'] ?>"
$cookie.Domain = $server_name
$session.Cookies.Add($cookie)

function UpdatePubKey {
	Write-Host "Updating public key..."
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
	return $true
}

function RecordHost {
	Write-Host "Recording account..."
	$body = @{"system" = "windows"; "ssh_user" = $env:USERNAME; "hostname" = $env:COMPUTERNAME; "shares" = @($env:USERPROFILE)} | ConvertTo-Json
	try
	{
		$r = Invoke-WebRequest -UseBasicParsing -Method PUT -WebSession $session -Body $body -Uri https://$server_name/record
    	$code = $r.StatusCode
    	Write-Host "Return code : $code"
	} catch {
		Write-Host "Error while recording account :"
		$streamReader = [System.IO.StreamReader]::new($_.Exception.Response.GetResponseStream())
		Write-Host $streamReader.ReadToEnd()
		$streamReader.Close()
		return $false
	}
	return $true
}

# Add cygwin base directory environment var
[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","C:\cygwin", [System.EnvironmentVariableTarget]::User)

# Update exec search PATH
if ($env:path.split(";") | where { $_ -eq "C:\cygwin\bin" }) {
	Write-Host "cygwin execution path is present."
}
else {
	[System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin\bin", [System.EnvironmentVariableTarget]::User)
}

if ((UpdatePubKey) -And (RecordHost)) {
	Write-Host "installation succeed."
} else {
	Write-Host "installation failed."	
}
pause