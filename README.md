# Sauvegarde poste individuels

Scripts pour la configuration des postes Linux, Windows, MacOS et serveur "backuppc" / apache permettant la sauvagarde des fichiers utilisateurs.

## Installation et mise à jour serveur

- Installation : git clone https://gricad-gitlab.univ-grenoble-alpes.fr/OSUG/INFRA/sauvegarde-poste-individuels
- Mise à jour : git pull
- Copier et modifier le fichier "config.php.example". Surtout les chaines "**CHANGER**"
- Dans le répertoire "sauvegarde-poste-individuels" : sudo ./update.php

## Installation compte utilisateur

- Tapez l'adresse du serveur dans la barre d'adresse de votre navigateur
- Télécharger les scripts nécessaires et les exécuter (voir instructions sur la page). 

## Architecture et concepts 

La sauvegarde est effectuée par le serveur backuppc qui initie la connection sur les machines ou se trouvent les fichiers à sauvegarder.

- La sauvegarde s'effectue grace à la combinaison du logiciel "rsync" via une session ssh utilisant le compte de l'utilisateur dont les fichiers doivent être sauvegardés.
- L'authentification est réalisée par l'utilisation d'un couple de clés assymétriques. La clé publique SSH du compte de l'utilisateur backuppc du serveur de sauvegarde est ajoutée sur chaque compte utilisateur cible.

### Mise en place de la sauvegarde

La mise en place de la sauvegarde nécessite :

#### Sur la machine cible

- Un serveur OpenSSH
- Rsync (cygwin sur Windows 10)
- Openssl et curl (ou Invoke-WebRequest en powershell).
- Autoriser la réponse au ping.
- Ajout de la clé publique SSH correpondant au compte backuppc sur le compte du ou des utilisateur(s) cible(s).

Dans le cas de windows, ces tâches nécessitent la connaissance d'un mot de passe de compte administrateur sur la machine cible.

#### Sur le serveur

- Serveur Apache, hôte virtuel (ex: "backup.osug.fr"), certificat pour connexion https.
- PHP FPM avec un "pool" spécial backuppc et service en PHP d'inscription et de detection des machines.
- memcached (données de session)
- websocketd (lancement d'actions longues via l'interface web)
- BackupPC.

### Inscription automatique

L'ajout d'un compte de sauvegarde utilisateur est effectué via un ensemble de services HTTP par des scripts dédiés téléchargeables depuis le site web du serveur. Une connexion AGALAN préalable sur le site est nécessaire. Les scripts ne sont utilisables que pendant un temps limité après leur téléchargement (utilisation d'un identifiant de session temporaire). 

Les services HTTP d'inscription sont :

- service de récupération de la clé SSH publique de l'utilisateur backuppc du serveur.
- service d'inscription du compte utilisateur (données : système, identifiant utilisateur local, nom de machine)

### Solutions pour la connexion aux machines lorsque l'adresse IP n'est pas connue à l'avance (VPN).

Il est possible d'indiquer une commande à backuppc pour la résolution "netbios" des noms de machines lorsque la résolution
DNS a échouée. Cette commande peut être un script qui renvoie l'adresse IP de la machine contenu dans une table mise à jour
dynamiquement par le service web.

#### identifiant de sauvegarde unique

Chaque compte utilisateur à sauvegarder sur chaque machine est identifié de façon unique par une chaine de caractère formée de la concaténation de :
- l'identifiant agalan
- un caractère souligné "\_"
- un nom de machine

Cet identifiant est ajouté à backuppc comme nom de machine dans le fichier "hosts" utilisé par le programme. Lors de la résolution, l'adresse IP correspondant à cet identifiant est fournie à backuppc par une commande dédiée (lookup.php).
L'ajout de l'identifiant agalan dans l'identifiant de sauvegarde est nécessaire pour permettre une configuration de sauvegarde différente pour chaque utilisateur d'une même machine (ex: répertoires sauvegardés, fréquences des sauvegardes). Ainsi que pour permettre à un utilisateur de ne contrôler que ses propres fichiers sauvegardés via l'interface de backuppc.

#### Adresses IPs multiples

*à faire*

#### Mise à jour des adresses IP dynamiques

- L'adresse IP statique de la machine est déterminée durant la phase d'installation. Cette phase doit donc être effectuée lorsque la machine se trouve sur site.
- Les données de résolution des adresses IP se trouvent dans la base de données SQLite "backuppc.db" 

#### Résolution des adresses

Lors de la phase de résolution initié par backuppc, la résolution DNS doit échouée. Le programme backuppc effectue alors une résolution "netbios" en appelant une commande dédiée spécifiée dans sa configuration.

Lors de cette résolution :
- Si une adresse IP dynamique de la machine a été noté et a moins de quelques secondes cette adresse est renvoyée.
- Sinon l'adresse IP fixe de la machine est renvoyée.

#### Déclenchement de la sauvegarde

- La sauvegarde est déclenchée volontairement par l'utilisateur via le site backuppc lorsqu'il n'est pas sur site. Lors de cette intervention l'adresse IP de la machine a été "captée" par le service HTTP. La sauvegarde va alors utilisée cette adresse dynamique. 
- La sauvegarde se déclenche automatiquement à interval régulier. L'adresse statique de la machine est renvoyée, si celle-ci répond au ping la sauvegarde est effectuée.

#### Problèmes non résolus

- Cas improbable ou la sauvegarde automatique se déclenche presque simultanément à un accès au service par l'utilisateur.
- Ajout automatique du certificat à Firefox (aucune solution trouvée actuellement pour l'ajout via un script.).

## Personnalisation

### Instructions d'installation

Les instructions d'installation permettent de décrire la procédure d'installation pour chaque système (Windows, Linux, Mac). Les instruction sont accessibles via un lien sur l'interface simplifiée. Chaque page est composée à partir de 3 fichiers HTML :
- un fichier d'entête
- les fichiers correspondants à chaque système.
- un fichier de pied de page

Le nom des fichiers est composé à partir d'un suffix ("header", "linux", "mac", "win", "footer"). Suivis d'un code langue facultatif (ex : "fr_FR") et de l'extension "php".

Par exemple :

- la page des instructions par défaut pour les systèmes linux se compose de :
	* "header.php"
	* "linux.php"
	* "footer.php"

- la version française des instructions pour les systèmes MacOS se compose de :
	* header.fr_FR.php
	* mac.fr_FR.php
	* footer.fr_FR.php

Si aucune des langues accéptées par l'utilisateur n'est définie, le fichier par défaut est utilisé.

Les fichiers par défaut contenant ces instructions (inclus dans le code donc non modifiables) se trouvent dans le répertoire "src/backup/templates/install" de la racine du code.

Pour surcharger un de ces fichiers afin de personnaliser les instructions, il suffit de créer un fichier portant le même nom dans le répertoire : "local/install" de la racine du code.

### scripts d'installation

Les scripts d'installation sont destinés à être éxecutés sur la machine de l'utilisateur afin de définir une sauvegarde sur le serveur. Il existe des versions pour chaque système (Linux, MacOS, Windows). Pour windows il existe un version permettant d'installer les services nécessaires (OpenSSH, rsync). Les scripts sont générés à partir de template PHP permettant d'intégrer des partie dynamique (nom du serveur d'origine, identifiant de session...)

Les script d'installation sont :
- **linux-user.sh.php** : installation/inscription de compte de sauvegarde pour Linux 
- **macos-user.sh.php** : installation/inscription de compte de sauvegarde pour MacOS 
- **win10-host.ps1.php** : installation des services nécessaires sur windows 10 et 11
- **win10-user.ps1.php** : installation/inscription de compte de sauvegarde pour Windows

Les scripts par défaut (non modifiables) se trouvent dans le répertoire "src/backup/templates/scripts" de la racine du code.

Pour surcharger un de ces fichiers afin de le personnaliser il suffit de créer un fichier portant le même nom dans le répertoire : "local/scripts" de la racine du code.

### templates PHP de configuration BackupPC

Les templates de configuration définissent les fichiers de configuration BackupPC spécifiques à un compte de sauvegarde (une machine pour BackupPC). Il existe une version pour chaque système (Linux, MacOS, Windows).

les templates de fichier de configuration sont :
- **config-template-linux.php** : template pour la configuration d'un compte sur Linux
- **config-template-macos.php** : template pour la configuration d'un compte sur MacOS
- **config-template-win10.php** : template pour la configuration d'un compte sur Windows 10 ou 11

Les scripts par défaut (non modifiables) se trouvent dans le répertoire "src/backup/templates" de la racine du code.

Pour surcharger un de ces fichiers afin de le personnaliser il suffit de créer un fichier portant le même nom dans le répertoire : "local" de la racine du code.

## Documentation développeur

Le système se compose de BackupPC 4.4.0 développé en Perl, d'un site web et de quelques outils en PHP.

Il y a deux types de requêtes traîtées par le serveurs apache :
- Les requêtes HTTP classiques sont toutes redirigées vers le script "/services.php".
- Les requêtes WebSocket sont redirigées vers le serveur websocketd qui à son tour appelle le script "/websocket.php"

Dans les deux cas le même cookie de session obtenu à l'issue de l'authentification est utilisé.

L'interface utilisateur frontale est un page HTML unique. Javascript, les requêtes AJAX
et websocket approvisionnent le contenu de la page. Le template de la page principale est "/src/backup/templates/simple.php".
Il y a deux autres pages : celle d'authentification "/src/backup/templates/login.php" et le rapport d'installation
"/src/backup/templates/install.php".

Les fichiers statiques (scripts JS, styles, images, polices) sont dans /http

Le code serveur est constitué de classes PHP contenues dans /src chargées automatiquement via l'autoloader de la classe "\_bootstrap" dans "/bootstrap.php"

Les classes principales sont les suivantes :

*à faire*
