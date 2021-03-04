
#======================================================================================
#
# Script d'installation du service de sauvegarde des poste individuels sur windows 10
#
# Version : Alpha 0.1
# Date : 03/03/2021
# Autorisation de l'execution : Set-ExecutionPolicy ByPass
#
#======================================================================================


$scriptdir = Split-Path $script:MyInvocation.MyCommand.Path

Start-Process powershell.exe -Verb Runas -Wait -ArgumentList "-File $scriptdir\admin-tasks.ps1"

# Ajout de la clé publique

$dir = -join($env:homedrive,$env:homepath,"\.ssh")
if (! (Test-Path -Path $dir )) {
    New-Item -ItemType directory -Path $dir
}
cp $scriptdir\id_rsa.pub $dir\authorized_keys

# Ajout de la variable d'environnement définissant le répertoire de base cygwin
[System.Environment]::SetEnvironmentVariable("CYGWIN_HOME","c:\cygwin64","User")

# Mise à jour du chemin de recherche des exécutables PATH

if ($env:path.split(";") | where { $_ -eq "C:\cygwin64\bin" }) {
	echo "Chemin d'exécution cygwin déjà présent."
}
else {
	[System.Environment]::SetEnvironmentVariable("PATH", $Env:Path + ";C:\cygwin64\bin", "User")
}

# Suppression de l'autorisation d'execution des scripts PS
#Set-ExecutionPolicy Restricted