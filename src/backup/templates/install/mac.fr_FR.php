			<div class="row" style="display: none" id="Mac">
				<div class="col">
					<h3 class="border-bottom">Installation MacOS X</h3>
					<p>Phase 1 : Activation partage.</p> 
					<ol>
						<li>Ouvrir "Préférences Système". </li>
						<li>Choisir "Partage".</li>
						<li>Cocher "session à distance".</li>
						<li>Sélectionner "Autoriser l'accès pour Tous les utilisateurs" ou s'assurer que le compte à sauvegarder apparait dans "Uniquement ces utilisateurs"</li>
						<li>Cocher l'option "Accorder aux utilisateurs distants l'accès à l'ensemble du disque" si elle est disponible.</li>
					</ol>
					<p>Phase 2 : installation du compte utilisateur.</p>
					<ol>
						<li>Cliquer sur <a href="/install/macos-user" download="Installation-sauvegarde-compte-macos.sh">le lien de téléchargement de "Installation-sauvegarde-compte-macos.sh"</a> le programme d'installation du compte utilisateur.</li>
						<li>Ouvrir une fenêtre de terminal et exécuter le programme avec l'interpréteur "bash" (sans privilèges) : "bash Installation-sauvegarde-compte-macos.sh"</li>
						<li>Entrer votre mot de passe pour autoriser l'ajout dans le "trousseau d'accès" de MacOS.</li>
					</ol>
					<p class="text-danger"><?= $warning ?></p>
				</div>
			</div>
