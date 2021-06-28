# Sauvegarde poste individuels

Scripts pour la configuration des postes linux, windows et serveur "backuppc" / apache permettant la sauvagarde des fichiers utilisateurs.

## Utilisation

- Tapez l'adresse du serveur dans la barre d'adresse de votre navigateur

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

## Description des services web

Toutes les requêtes utilisent le protocole sécurisé HTTPS. Un certificat client signé par la CA backuppc est nécessaire pour l'accès aux services HTTPS. Un certificat administrateur est nécessaire pour l'accès aux services d'inscription d'une machine.

- récupération de la clé publique SSH backuppc :
  * URI : /pubkey
  * Méthode : GET
  * Entrée : aucune
  * Sortie : clé publique SSH à ajouter à "authorized_keys"

** à refaire **

- enregistrement d'une nouvelle machine 
  * URI : /record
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

