
#======================================================================================
#
# Script d'installation du service de sauvegarde des poste individuels sur windows 10
#
# Version : Alpha 0.1
# Date : 10/03/2021
#
#======================================================================================

$backup_addr = "192.168.122.1"
$scriptdir = Split-Path $script:MyInvocation.MyCommand.Path

# Start-Process "powershell.exe" -Verb Runas -Wait -ArgumentList "-File $scriptdir\admtasks.ps1"
Start-Process "cmd.exe" -Verb Runas -Wait -ArgumentList "/C $scriptdir\admstart.bat $scriptdir\admtasks.ps1"

# Ajout de la clé publique

$dir = -join($env:homedrive,$env:homepath,"\.ssh")
if (! (Test-Path -Path $dir )) {
    New-Item -ItemType directory -Path $dir
}
Copy-Item -Force -Path $scriptdir\id_rsa.pub -Destination $dir\authorized_keys

# Ajout de la variable d'environnement définissant le répertoire de base cygwin
[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","c:\cygwin64","User")

# Mise à jour du chemin de recherche des exécutables PATH

if ($env:path.split(";") | where { $_ -eq "C:\cygwin64\bin" }) {
    echo "Chemin d'exécution cygwin déjà présent."
}
else {
    [System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin64\bin", "User")
}

# récupération du nom d'utilisateur LDAP
$ldap_login = Read-Host -Prompt 'Identifiant LDAP'

# appel du service d'enregistrement de poste
$R = Invoke-WebRequest -UseBasicParsing -Uri "http://$backup_addr/record:$env:username($ldap_login)@$env:computername"

# Suppression de l'autorisation d'execution des scripts PS
#Set-ExecutionPolicy -Scope currentuser Restricted
