<div class="row" style="display: none" id="Mac">
	<div class="col">
		<h3 class="border-bottom">Installation MacOS X</h3>
		
		<p>Phase 1 : Mise à jour de Rsync. </p>
		<ol>
			<li> Installer "Xcode" depuis l'App store </li>
			<li> Installer Homebrew s'il n'est pas déjà sur l'ordinateur via la commande : /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)" </li>
			<li> Mettre à jour Rsync : sudo brew install rsync </li>
			<li> Vérifier la version : rsync --version </li>
			<li> Il faut que la version soit en 3.X.X </li>
		</ol>
		<p>Phase 2 : Activation partage.</p> 
		<ol>
			<li>Ouvrir "Préférences Système". </li>
			<li>Choisir "Partage".</li>
			<li>Cocher "session à distance".</li>
			<li>Sélectionner "Autoriser l'accès pour Tous les utilisateurs" ou s'assurer que le compte à sauvegarder apparait dans "Uniquement ces utilisateurs"</li>
			<li>ATTENTION : Vous devez donner l'acces à VOTRE compte et non celui qui s'appelle backuppc.</li> 
			<li>Cocher l'option "Accorder aux utilisateurs distants l'accès à l'ensemble du disque" si elle est disponible.</li>
		</ol>
		<p>Phase 3 : Installation du compte utilisateur.</p>
		<ol>
			<li>Cliquer sur <a href="/install/macos-user" download="Backup-account-installation-macos.sh">le lien de téléchargement de "Backup-account-installation-macos.sh"</a> le programme d'installation du compte utilisateur.</li>
			<li>Ouvrir une fenêtre de terminal et exécuter le programme avec l'interpréteur "bash" (sans privilèges) : "bash Backup-account-installation-macos.sh"</li>
			<li>Entrer votre mot de passe pour autoriser l'ajout dans le "trousseau d'accès" de MacOS.</li>
			<li>Si vous utilisez Firefox ajoutez le certificat "<?= $this['SERVER_NAME'] ?>.pfx" qui a été créé dans le même répertoire que le script (Sans mot de passe). Pour cela rendez-vous dans "paramètres", "vie privée et sécurité". Tout en bas dans la rubrique "certificats" cliquez sur le bouton "voir les certificats". Rendez-vous dans l\'Onglet "vos certificats". Cliquez sur le bouton "importer", choisissez le fichier et cliquez sur "ouvrir". Validez un mot de passe vide. Redémarrez Firefox.</li>
		</ol>
		<p>Phase 4 : Indiquer le chemin d'execution Rsync.</p>
		<ol>
			<li> Envoyer un mail à isterre-sos@univ-grenoble-alpes.fr, indiquant l'inscription à BackupPC ainsi que le resultat de la commande : which rsync </li>
			<!--
			<li> Sur la page principale de BackupPC, cliquer sur l'onglet "Interface Complète" en haut à droite.</li>
			<li> Cliquer sur l'onglet "Modifier la configuration" dans le menu de gauche.</li>
			<li> Cliquer sur l'onglet Xfer. </li>
			<li> Dans la partie "Chemins/Commandes/Args Rsync", remplacer ce qu'il y a dans le champ "RsyncClientPath" par "/usr/local/bin/rsync".</li>
			<li> Remonter et sauvegarder la configuration en cliquant sur le bouton "Sauvegarder".</li>
			-->
		</ol>
	</div>
</div>
