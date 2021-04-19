# Sauvegarde poste individuels

Scripts pour la configuration des postes linux, windows et serveur "backuppc" / apache permettant la sauvagarde des fichiers utilisateurs.

## Utilisation test

### Windows 10

- Copier le contenu du répertoire win10 sur une clé ou tout autre support amovible. Le fichier de certificat admin.p12 doit rester privé.
- Ouvrir une session de l'utilisateur dont les fichiers doivent être sauvegardé.
  * Le nom de l'utilisateur doit être le même que le compte agalan
  * Les quinze premiers caractères de la chaine formée de la concaténation du nom de l'utilisateur, d'un tiré et du nom de la machine doivent former un identifiant unique.
- Connecter la clé sur la machine windows.
- double cliquer sur le fichier "start" (start.bat)
  * la procédure nécessite la connaissance du mot de passe d'un compte administrateur windows
- Vérfier l'installation à l'aide d'un navigateur en entrant l'adresse du serveur de sauvegarde. (la procédure installe un certificat utilisateur dans le magasin de certificat de windows. Ce magasin n'est pas utilisé par firefox. Pour utiliser firefox il faut ajouter le certificat "backup.pfx" créé à la racine du répertoire de l'utilisateur.) 

## Méthode de sauvegarde 

La sauvegarde est effectuée par le serveur backuppc qui initie la connection sur les machines ou se trouvent les fichiers à sauvegarder.

- La sauvegarde s'effectue grace à la combinaison du logiciel "rsync" via une session ssh utilisant le compte de l'utilisateur dont les fichiers doivent être sauvegardés (sur Linux et Windows 10).
- l'authentification est réalisée par l'utilisation d'un couple de clés assymétriques. La clé publique du compte de l'utilisateur backuppc du serveur de sauvegarde est ajoutée sur chaque compte utilisateur cible.

## Mise en place de la sauvegarde sur la machine cible

La mise en place de la sauvegarde nécessite :

### Sur la machine cible

- Un serveur OpenSSH
- Rsync (cygwin sur Windows 10)
- Openssl et curl (ou requête powershell) dans le cas de la solution 1 (voir ci après).
- Autoriser la réponse au ping.
- Ajout de la clé publique correpondant au compte backuppc sur le compte du ou des utilisateur(s) cible(s).

Ces tâches nécessitent la connaissance d'un mot de passe de compte administrateur sur la machine cible.

### Sur le serveur

- Serveur Apache, hôte virtuel "backup.osug.fr", certificat pour connexion https, authentification LDAP.
- PHP FPM avec un "pool" spécial backuppc et service en PHP d'inscription et de detection des machines.
- Backuppc.
- Une autorité de certfication racine (autosignée) dédiée dans le cas de la solution 1 (que nous appelerons CA-B)

## Solutions pour la connexion aux machines lorsque l'adresse IP n'est pas connue à l'avance (VPN).

Il est possible d'indiquer une commande à backuppc pour la résolution des noms de machines lorsque la résolution DNS a échouée. Cette commande peut être un script qui renvoie l'adresse IP de la machine contenu dans une table mise à jour dynamiquement par un service web.

### Solution 1

- La sauvegarde est déclenchée volontairement par l'utilisateur via le site backuppc lorsqu'il n'est pas sur site.
- Le service en PHP intercepte toutes les requêtes HTTP et met à jour la table des adresses IP avec la nouvelle adresse de la machine.
- Le nom de la machine est identifié grace à la présence d'un certificat client dont le CN contient les noms de l'utilisateur et de la machine.
- Le certificat client doit être installé sur tous les navigateurs susceptibles d'être utilisés pour se connecter au site de backuppc.

Problèmes non résolus :

- Reprise des sauvegardes automatiques lorsque la machine est à nouveau sur site.
- Ajout automatique du certificat à Firefox (aucune solution trouvée actuellement pour l'ajout via un script. Peut-être via GPO ?).

### Solution 2

L'ouverture de session sur la machine provoque le lancement d'un script qui effectue une requête sur un service web dédié afin de mettre à jour la table des adresses IP.

Implications :

Les sauvegardes automatiques continue même en télétravail.

## Installation automatique sur Windows 10

L'installation sur windows est effectué par des scripts batch et powershell à partir d'une clé usb depuis la session de l'utilisateur à sauvegarder. La connaissance du mot de passe d'un compte adminitrateur sur la machine est nécessaire.

### Cas de la solution 1 :

Les scripts d'installation effectuent : 
- L'installation du serveur OpenSSH distribué par Microsoft (Changement du shell par défaut pour powershell).
- L'installation de Cygwin (sans connexion) avec rsync (pour backuppc) et openssl (pour la création d'une clé privée, d'une Certificate Signing Request et la conversion en PKCS12).
- Une demande du login LDAP de l'utilisateur ? (cas ou le login local n'est pas le même que le login LDAP)
- La création d'une clé privée et d'un CSR dont le CN contient le nom de l'utilisateur et le nom de la machine (la combinaison des deux doit être unique sur tout le parc de machines)
- Une requête pour l'inscription de la machine dans la base de backuppc (modification du hosts de backuppc, création d'un fichier de configuration dédié pour la machine, ajout de la machine dans la table des adresse IP). Un certificat client admin est nécessaire pour cette requête (doit être présent sur la clé). La CSR est envoyée dans la requête (POST PUT ? Dépend des capacités de powershell). La requête retourne Un cerfificat signée par la CA dédiée (CA-B)
- L'ajout du certificat au "Microsoft certificate store" pour l'utilisateur.
- L'ajout d'une règle au firewall pour autoriser la réponse au "ping".

### Cas de la solution 2 :

Les scripts d'installation effectuent : 
- L'installation du serveur OpenSSH distribué par Microsoft (Changement du shell par défaut pour powershell).
- L'installation de Cygwin (sans connexion) avec rsync.
- Une demande du login LDAP de l'utilisateur ? (cas ou le login local n'est pas le même que le login LDAP)
- Une requête pour l'inscription de la machine dans la base de backuppc (modification du hosts de backuppc, création d'un fichier de configuration dédié pour la machine, ajout de la machine dans la table des adresse IP).
- L'ajout d'une règle au firewall pour autoriser la réponse au "ping".

## Description des fichiers

Serveur :

- server/apache-virtualhost.conf : fichier de configuration de l'hôte virtuel "backup.osug.fr"
- server/host-config-template.php : template de création de fichier de configuration machine dédié backuppc.
- server/lookup.php : programme de résolution nom => IP dynamique.
- server/php-fpm-pool.conf : fichier de configuration pool PHP pour l'utilisateur backuppc (tous les services tournent avec les droits backuppc)
- server/web-service.php : service web en PHP.
- server/install.sh : script d'installation de la solution sur serveur (debian / ubuntu)

Windows 10 :

- win10/start.bat : fichier de lancement de l'installation (supprime la police de sécurité d'execution des scripts PS)
- win10/bckinst.ps1 : fichier powershell d'installation partie avec les droits utilisateur.
- win10/admstart.bat : fichier de lancement de l'installation admin (suppression execution policy pour admin)
- win10/admtasks.ps1 : fichier installation avec droits admin.

Linux :

do do.
 
## Description des services web

- enregistrement d'une nouvelle machine
  URI:"/record:login_pc(login_ldap)@(pc_name)"
  method:GET / POST selon solution choisie
  protocol:https
  data:"csr=csr" solution 1

- vérfification connexion SSH ?
  URI:"/verify:"
  method:GET
  protocol:https

- infos diverses
  URI:"/infos:"

- enregistrement volontaire d'une nouvelle IP pour la machine
  URI:"/ping:nom_utilisateur@nom_pc"
  method:GET
  protocol:https
 