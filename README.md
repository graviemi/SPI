# Sauvegarde poste individuels

Scripts pour la configuration des postes linux, windows et serveur "backuppc" / apache permettant la sauvagarde des fichiers utilisateurs.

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
- Création d'un certificat utilisateur signé par la CA backuppc.

Ces tâches nécessitent la connaissance d'un mot de passe de compte administrateur sur la machine cible.

#### Sur le serveur

- Serveur Apache, hôte virtuel (ex: "backup.osug.fr"), certificat pour connexion https.
- PHP FPM avec un "pool" spécial backuppc et service en PHP d'inscription et de detection des machines.
- memcached (données de session)
- websocketd (lancement d'actions longues via l'interface web)
- BackupPC.
- Une autorité de certfication racine (autosignée) dédiée désignée "CA backuppc"

### Inscription automatique

L'ajout d'un compte de sauvegarde utilisateur est effectué via un ensemble de services HTTP par des scripts dédiés téléchargeables
depuis le site web du serveur. Une connexion AGALAN préalable sur le site est nécessaire. Les scripts ne sont utilisables que
pendant un temps limité après leur téléchargement (utilisation d'un identifiant de session temporaire). 

Les services HTTP d'inscription sont :

- service de récupération de la clé SSH publique de l'utilisateur backuppc du serveur.
- service d'inscription du compte utilisateur (données : système, identifiant utilisateur local, nom de machine)
- service de signature de certificat dont le CN est l'identifiant unique de sauvegarde (ID AGALAN + '\_' + nom machine)

### Solutions pour la connexion aux machines lorsque l'adresse IP n'est pas connue à l'avance (VPN).

Il est possible d'indiquer une commande à backuppc pour la résolution "netbios" des noms de machines lorsque la résolution
DNS a échouée. Cette commande peut être un script qui renvoie l'adresse IP de la machine contenu dans une table mise à jour
dynamiquement par le service web.

#### identifiant de sauvegarde unique

Chaque compte utilisateur à sauvegarder sur chaque machine est identifié de façon unique par une chaine de caractère formée de la concaténation de :
- l'identifiant agalan
- un caractère souligné "\_"
- un nom de machine

Cet identifiant est ajouté à backuppc comme nom de machine dans le fichier "hosts" utilisé par le programme. Lors de la résolution l'adresse IP correspondant à cet identifiant est fournie à backuppc par une commande dédiée (lookup.php).
L'ajout de l'identifiant agalan dans l'identifiant de sauvegarde est nécessaire pour permettre une configuration de sauvegarde différente pour chaque utilisateur d'une même machine (ex: répertoires sauvegardés, fréquences des sauvegardes). Ainsi que pour permettre à un utilisateur de ne contrôler que ses propres fichiers sauvegardés via l'interface de backuppc.

#### Mise à jour des adresses IP dynamiques

Le certificat créé lors de l'installation de la machine indique l'identifiant de sauvegarde dans le CN (Common Name). L'accès à l'application web associée à backuppc est encapsulé dans le service HTTP par lequel passent toutes les requêtes. Ce service maintient un fichier de correspondance entre les identifiants de sauvegarde, l'adresse IP statique de la machine et la dernière adresse IP dynamique connue de la machine avec une date de mise à jour.
- L'adresse IP statique de la machine est déterminée durant la phase d'installation. Cette phase doit donc être effectuée lorsque la machine se trouve sur site.
- Deux bases de données Berkeley DB 4 sont utilisées pour la résolution des noms et la résolution inverse.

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

- /src/backup/backuppc.class.php : interaction avec les fichiers de backuppc.
- /src/backup/CA.class.php : signature des certificats de comptes de sauvegarde.
- /src/backup/conf.class.php : encapsulation des paramètres de configuration.
- /src/backup/directory.class.php : lecture des fichiers de répertoire BackupPC via le hash du fichier "attrib_..."
- /src/backup/dynhosts.class.php : gestion de la base clé valeur db4 pour la résolution des noms de compte de sauvegarde (identifiant de sauvegarde => IP statique, IP dynamique, date de récupération de l'IP dynamique, nom de login ssh).
- /src/backup/exception.class.php : classe des exceptions programme.
- /src/backup/network.class.php : classe utilitaire pour les tests de connexion au compte utilisateur.
- /src/backup/quota.class.php : gestion de la base clé valeur db4 contenant les quotas utilisateur (nom d'utilisateur => espace disque utilisé).
- /src/backup/services.class.php : prise en charge des requêtes HTTP. Chaque URL d'un service correspond à une méthode
de la classe. Des données peuvent être passées dans l'URL aprés un ":".
- /src/backup/websocketd.class.php : prise en charge des connexions websocket. Chaque URL d'un service correspond à une
méthode de la classe.
- /src/tools : contient des classes utilitaires.