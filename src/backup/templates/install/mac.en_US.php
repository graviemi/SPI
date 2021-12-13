			<div class="row" style="display: none" id="Mac">
				<div class="col">
					<h3 class="border-bottom">MacOS installation</h3>
					<p>Step 1 : Actived sharing.</p> 
					<ol>
						<li>Open "System Preferences". </li>
						<li>Select "Sharing".</li>
						<li>Check "Remote Login".</li>
						<li>Select "Allow access for: All user" or verify that the backuped account is in "Only these users"</li>
						<li>Check option "Allow full disk access for remote users" if it exist.</li>
					</ol>
					<p>Step 2 : user account installation.</p>
					<ol>
						<li>Clic on <a href="/install/macos-user" download="Installation-sauvegarde-compte-macos.sh">le lien de téléchargement de "Installation-sauvegarde-compte-macos.sh"</a> the install script.</li>
						<li>Open terminal, go to the "Download" directory and execute the script with "bash" (without privileges) : "bash Installation-sauvegarde-compte-macos.sh"</li>
						<li>Enter your password to autorise MacOS "Keychain access" add.</li>
					</ol>
					<p class="text-danger"><?= $warning ?></p>
				</div>
			</div>
