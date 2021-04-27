# Sauvegarde poste individuels

Scripts pour la configuration des postes linux, windows et serveur "backuppc" / apache permettant la sauvagarde des fichiers utilisateurs.

## Utilisation (tests)

### Windows 10

- Utiliser la command "sudo make-install.sh" pour générer les fichiers d'installation en fonction du système cible dans un répertoire choisi. Ex: make-install.sh win10 ./tmp
- Ouvrir sur la machine cible une session de l'utilisateur dont les fichiers doivent être sauvegardé.
  * Le nom de l'utilisateur doit être le même que le compte agalan
  * La chaine de caractères formée de la concaténation du nom de l'utilisateur, d'un tiré et du nom de la machine doit être unique.
- Rendre les fichiers d'installation accessibles sur la machine cible. 
- Double cliquer sur le fichier "start" (start.bat)
  * La procédure nécessite la connaissance du mot de passe d'un compte administrateur windows
- Vérfier l'installation à l'aide d'un navigateur en entrant l'adresse du serveur de sauvegarde. (la procédure installe un certificat utilisateur dans le magasin de certificat de windows. Ce magasin n'est pas utilisé par firefox. Pour utiliser firefox il faut lui ajouter le certificat "backup.pfx" créé à la racine du répertoire de l'utilisateur.)
  * l'identifiant et le mot de passe agalan sont nécessaires pour accéder à l'interface.
  * Un test de connexion au serveur peut-être réalisé en utilisant l'URL : https://adresse_serveur/infos (donne les infos PHP)
- le serveur de test est actuellement "backup.osug.fr"

### MacOS

- Utiliser la command "make-install.sh" pour générer les fichiers d'installation en fonction du système cible dans un répertoire choisi. Ex: make-install.sh win10 ./tmp
- Ouvrir sur la machine cible une session de l'utilisateur dont les fichiers doivent être sauvegardé.
  * Le nom de l'utilisateur doit être le même que le compte agalan
  * La chaine de caractères formée de la concaténation du nom de l'utilisateur, d'un tiré et du nom de la machine doit être unique.
- Rendre les fichiers d'installation accessibles sur la machine cible. 
- Activer la connexion SSH : Préférence système > Partages > Cocher "Sessions à distance"
- Exécuter "install.sh"
- Vérfier l'installation à l'aide d'un navigateur en entrant l'adresse du serveur de sauvegarde. (la procédure installe un certificat utilisateur dans le magasin de certificat de MacOS. Ce magasin n'est pas utilisé par firefox. Pour utiliser firefox il faut lui ajouter le certificat "backup.pfx" créé à la racine du répertoire de l'utilisateur.)
  * l'identifiant et le mot de passe agalan sont nécessaires pour accéder à l'interface.
  * Un test de connexion au serveur peut-être réalisé en utilisant l'URL : https://adresse_serveur/infos (donne les infos PHP)
- le serveur de test est actuellement "backup.osug.fr"

## Architecture et concepts 

La sauvegarde est effectuée par le serveur backuppc qui initie la connection sur les machines ou se trouvent les fichiers à sauvegarder.

- La sauvegarde s'effectue grace à la combinaison du logiciel "rsync" via une session ssh utilisant le compte de l'utilisateur dont les fichiers doivent être sauvegardés (sur Linux et Windows 10).
- L'authentification est réalisée par l'utilisation d'un couple de clés assymétriques. La clé publique SSH du compte de l'utilisateur backuppc du serveur de sauvegarde est ajoutée sur chaque compte utilisateur cible.

### Mise en place de la sauvegarde sur la machine cible

La mise en place de la sauvegarde nécessite :

#### Sur la machine cible

- Un serveur OpenSSH
- Rsync (cygwin sur Windows 10)
- Openssl et curl (ou Invoke-WebRequest en powershell).
- Autoriser la réponse au ping.
- Ajout de la clé publique SSH correpondant au compte backuppc sur le compte du ou des utilisateur(s) cible(s).
- Création d'un certificat utilisateur signé par la CA backuppc.

Ces tâches nécessitent la connaissance d'un mot de passe de compte administrateur sur la machine cible.

#### Sur le serveur

- Serveur Apache, hôte virtuel "backup.osug.fr", certificat pour connexion https, authentification LDAP.
- PHP FPM avec un "pool" spécial backuppc et service en PHP d'inscription et de detection des machines.
- Backuppc.
- Une autorité de certfication racine (autosignée) dédiée désignée "CA backuppc"

### Solutions pour la connexion aux machines lorsque l'adresse IP n'est pas connue à l'avance (VPN).

Il est possible d'indiquer une commande à backuppc pour la résolution "netbios" des noms de machines lorsque la résolution DNS a échouée. Cette commande peut être un script qui renvoie l'adresse IP de la machine contenu dans une table mise à jour dynamiquement par le service web.

#### identifiant de sauvegarde unique

Chaque compte utilisateur à sauvegarder sur chaque machine est identifié de façon unique par une chaine de caractère formée de la concaténation de :
- l'identifiant agalan
- un caractère souligné "\_"
- le nom "local" de la machine

Cet identifiant est ajouté à backuppc comme nom de machine dans le fichier "hosts" utilisé par le programme. Lors de la résolution l'adresse IP correspondant à cet identifiant est fournie à backuppc par une commande dédiée.
L'ajout de l'identifiant agalan dans l'identifiant de sauvegarde est nécessaire pour permettre une configuration de sauvegarde différente pour chaque utilisateur d'une même machine (ex: répertoires sauvegardés, fréquences des sauvegardes). Ainsi que pour permettre à un utilisateur de ne contrôler que ses propres fichiers sauvegardés via l'interface de backuppc.

#### Mise à jour des adresses IP dynamiques

Le certificat créé lors de l'installation de la machine indique dans le CN le l'identifiant de sauvegarde. L'accès à l'application web associée à backuppc est encapsulé dans le service HTTP par lequel passent toutes les requêtes. Ce service maintient un fichier de correspondance entre les identifiants de sauvegarde, l'adresse IP statique de la machine et la dernière adresse IP dynamique connue de la machine avec une date de mise à jour.
- L'adresse IP statique de la machine est déterminée durant la phase d'installation. Cette phase doit donc être effectuée lorsque la machine se trouve sur site.
- Le fichier de correspondance est (pour l'instant) un fichier texte simple comportant une adresse par ligne.

#### Résolution des adresses

Lors de la phase de résolution initié par backuppc, la résolution DNS doit échouée. Dans ce but un suffix DNS inexistant est ajouté à l'identifiant de sauvegarde (ex: .backuppc). Le programme backuppc effectue alors une résolution "netbios" en appelant une commande dédiée spécifiée dans sa configuration.

Lors de cette résolution :
- Si une adresse IP dynamique de la machine a été noté et a moins de quelques secondes cette adresse est renvoyée.
- Sinon l'adresse IP statique de la machine est renvoyée.

#### Déclenchement de la sauvegarde

- La sauvegarde est déclenchée volontairement par l'utilisateur via le site backuppc lorsqu'il n'est pas sur site. Lors de cette intervention l'adresse IP de la machine a été "captée" par le service HTTP. La sauvegarde va alors utilisée cette adresse dynamique. 
- La sauvegarde se déclenche automatiquement à interval régulier. L'adresse statique de la machine est renvoyée, si celle-ci répond au ping la sauvegarde est effectuée.

#### Problèmes non résolus

- Cas improbable ou la sauvegarde automatique se déclenche presque simultanément à un accès au service par l'utilisateur.
- Ajout automatique du certificat à Firefox (aucune solution trouvée actuellement pour l'ajout via un script. Peut-être via GPO ?).

## Description des services web

Toutes les requêtes utilisent le protocole sécurisé HTTPS. Un certificat client signé par la CA backuppc est nécessaire pour l'accès aux services HTTPS. Un certificat administrateur est nécessaire pour l'accès aux services d'inscription d'une machine.

- récupération de la clé publique SSH backuppc :
  * URI : /pubkey
  * Méthode : GET
  * Entrée : aucune
  * Sortie : clé publique SSH à ajouter à "authorized_keys"

- enregistrement d'une nouvelle machine
  * URI : /record:identfiant_agalan@nom_machine
  * Méthode : GET
  * Entrée : aucune
  * Sortie : aucune

- signature d'un certificat utilisateur
  * URI : /sign
  * Méthode : PUT
  * Entrée : CSR
  * Sortie : certificat au format PEM

- infos PHP
  * URI : /infos
  * Méthode : GET
  * Entrée : aucune
  * Sortie : Aucune

- interface backuppc
  * URI : /backuppc/.*

## Installation

### Installation automatique sur Windows 10

L'installation sur windows est effectué par des scripts batch et powershell à partir d'une clé usb depuis la session de l'utilisateur à sauvegarder. La connaissance du mot de passe d'un compte adminitrateur sur la machine est nécessaire.

Les scripts d'installation effectuent : 
- L'installation du serveur OpenSSH distribué par Microsoft (Changement du shell par défaut pour powershell).
- L'installation de Cygwin (sans connexion) avec rsync (pour backuppc) et openssl (pour la création d'une clé privée, d'une Certificate Signing Request et la conversion en PKCS12).
- La création d'une clé privée et d'un CSR dont le CN contient le nom de l'utilisateur et le nom de la machine (la combinaison des deux doit être unique sur tout le parc de machines)
- Une requête pour l'inscription de la machine dans la base de backuppc (modification du hosts de backuppc, création d'un fichier de configuration dédié pour la machine, ajout de la machine dans la table des adresse IP). Un certificat client admin est nécessaire pour cette requête (doit être présent sur la clé). La CSR est envoyée dans la requête (POST PUT ? Dépend des capacités de powershell). La requête retourne Un cerfificat signée par la CA dédiée (CA-B)
- L'ajout du certificat au "Microsoft certificate store" pour l'utilisateur.
- L'ajout d'une règle au firewall pour autoriser la réponse au "ping".

## Description des fichiers

- **make-install.sh** : script de création des scripts d'installation pour un système cible donnée. Génère également un certificat administrateur.

### répertoire "server"

- **config.php** : paramètres de configuration source utilisé dans les modèles.
- **backup.conf.php** : modèle du fichier de configuration apache virtual host "backup.osug.fr"
- **config.sh.php** : modèle du fichier des constantes BASH.
- **create-admin-certificate.sh** : script de création d'un certificat administrateur backuppc "admin.p12"
- **create-CA.sh** : script de création d'une CA racine backuppc
- **config-template-linux.php** : modèle du fichier de configuration backuppc pour machine Linux
- **config-template-macos.php** : modèle du fichier de configuration backuppc pour machine Mac
- **config-template-win10.php** : modèle du fichier de configuration backuppc pour machine Windows 10
- **install.sh** : script d'installation serveur
- **lookup.php** : commande de résolution "netbios" d'adresse IP
- **message.php** : modèle HTML des messages d'erreur.
- **openssl-ca.cnf.php** : modèle du fichier de configuration OpenSSL pour la CA backuppc
- **openssl.cnf** : fichier de confoiguration OpenSSL pour la signature des certificats utilisateur
- **php-fpm-pool.conf** : pool PHP FPM dédiée au service backuppc (tous les processus appartienent à l'utilisateur et au groupe "backuppc")
- **services.php** : code PHP des services HTTPS. Passage unique de toutes les requêtes HTTPS. 


### répertoire "win10"

- **start.bat** : fichier de lancement de l'installation (supprime la police de sécurité d'execution des scripts PS)
- **config.ps1.php** : modèle du fichier de configuration (utilisé par make-install.sh)
- **library.ps1** : fichier des fonctions powershell
- **install.ps1** : script d'installation complète powershell
- **record.ps1** : script d'inscription et de récupération de la clé publique SSH backuppc.
- **sign.ps1** : script de signature et installation (sauf firefox) d'un nouveau certficat utilisateur (si ancien, doit être supprimé à la main)
- **cygwin** : répertoire fichiers d'installation hors ligne de cygwin.

### répertoire "macos"

- **config.sh.php** : modèle du fichier de configuration (utilisé par make-install.sh)
- **install.sh** : script bash d'installation
- **library.sh** : fonctions bash d'installation
- **record.sh** : script bash d'enregistrement de machine
- **sign.sh** : script bash de signature et d'instllation de certificat utilisateur.

### répertoire "linux"

- **config.sh.php** : modèle du fichier de configuration (utilisé par make-install.sh)
- **install.sh** : script bash d'installation
- **library.sh** : fonctions bash d'installation
- **record.sh** : script bash d'enregistrement de machine
- **sign.sh** : script bash de signature et d'instllation de certificat utilisateur.
 
 