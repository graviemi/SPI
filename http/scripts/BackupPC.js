String.prototype.escapeHTML = function() {
	return this.replace(/&/g, "&amp;")
		.replace('<','&lt;')
		.replace('>','&gt;')
		.replace('"','&quot;')
		.replace('\'','&#039;');
};

var BackupPC = (function () {

	// membres privés
	var _text = {
		'fr_FR': {
			'add-ip': 'enregistrer une nouvelle adresse IP',
			'add-to-cart' : 'ajouter au panier de récupération',
			'aid' : 'compte',
			'back': 'en arrière',
			'backup-configure':'Configurer',
			'backup-date' : 'dernière sauvegarde',
			'backup-destroy':'Détruire',
			'backup-disable':'Désactiver',
			'backup-fails' : 'nombre d\'échecs',
			'backup-launch':'Démarrer une sauvegarde',
			'backup-location' : 'emplacement de sauvegarde',
			'backup-new-ip':'Enregistrer une nouvelle IP',
			'backup-reason' : 'raison',
			'backup-ssh-key':'Mettre à jour la clé SSH',
			'backup-state' : 'état',
			'con_failed': 'a échouée',
			'con_success': 'réussie',
			'confirm' : 'Êtes-vous certain ?',
			'confirm-hostkey-update' : (ip,backup_id) => `Cliquez sur "Ok" pour confirmer que l\'adresse IP "${ip}" correspond bien au compte "${backup_id}" actuellement ?\nAttention : une erreur risque de compromettre les données de sauvegardes.`,
			'Disabled_AllBackupsDisabled': 'désactivé',
			'Disabled_OnlyManualBackups': 'auto désactivé',  
			'dump-all-to-trash' : 'jeter toutes les versions à la poubelle',
			'dump-to-trash' : 'jeter à la poubelle',
			'dyn-ip' : 'IP dynamique',
			'fail':'échec',
			'failed-save':'échec sauvegarde',
			'full': 'complète',
			'incr': 'incrémentielle',
			'last-reminder' : 'dernière notification envoyée',
			'login' : 'identifiant',
			'lost_con': 'Connexion perdue.\nRecharger la page ?',
			'max' : 'maximum',
			'max-quota' : 'limite de quota pour',
			'net-diag': 'diagnostic réseau',
			'new-account': 'nouveau compte',
			'new-ip-for': 'Nouvelle adresse IP pour',
			'not-found': 'introuvable',
			'partial': 'partielle',
			'path-in-cart' : 'Impossible : un élément enfant est dans le panier de récupération.',
			'ping_nok': 'aucune',
			'ping_ok': 'reçue',
			'Reason_archive_canceled_by_user': 'archivage annulé par l\'utilisateur',
			'Reason_archive_done': 'archivage terminé',
			'Reason_archive_failed': 'l\'archivage a échoué',
			'Reason_backup_canceled_by_user': 'sauvegarde annulée par l\'utilisateur',
			'Reason_backup_done': 'terminé',
			'Reason_backup_failed': 'échec',
			'Reason_no_ping': 'pas de ping',
			'Reason_not_found': 'non trouvé',
			'Reason_nothing_to_do': 'bon',
			'Reason_over_quota': 'quota épuisé',
			'Reason_restore_canceled_by_user': 'restauration annulée par l\'utilisateur',
			'Reason_restore_done': 'restauration terminée',
			'Reason_restore_failed': 'la restauration a échoué',
			'Reason_unplug': 'déconnexion',
			'register-ip-warning':'ATTENTION !\nN\'enregistrez cette addresse IP que si elle est associée de façon permanente à cette machine.\nContinuer ?',
			'registered-ip': 'adresse IP enregistrée',
			'registered-ip-help': 'cette adresse IP est régulièrement visitée par le serveur permettant une sauvegarde automatique.',
			'remove-backup-confirm': (name) => `ATTENTION !\nVous vous apprêtez à supprimer "${name}",\nainsi que tous ses fichiers sauvegardés !\nVoulez-vous continuer ? (irréversible)`,
			'rm-backup': 'supprimer ce compte',
			'session-expired': 'Session expirée.\nRecharger la page ?',
			'session-expired':'Votre session a expiré.\nRecharger la page ?',
			'size' : 'taille',
			'static-ip' : 'IP statique',
			'Status_backup_in_progress': 'en cours',
			'Status_backup_starting': 'démarrage',
			'Status_idle': 'oisif',
			'Status_link_pending': 'en attente de l\'édition de liens',
			'Status_link_running': 'édition de liens en cours',
			'Status_restore_in_progress': 'restauration en cours',
			'Status_restore_starting': 'début de la restauration',
			'successful-change' : 'modifié avec succés',
			'successful-save':'sauvegarde réussie',
			'syntax-error': 'Erreur de syntaxe',
			'uid' : 'id utilisateur',
			'unregistered-ip': 'adresse IP non enregistrée',
			'unregistered-ip-help': 'cette adresse IP n\'est pas connue du serveur, la sauvegarde doit être déclenchée manuellement.',
			'verbose-dump-warning': 'cette fonction lance une sauvegarde réelle détaillée de ce compte. Cela peut durer longtemps. Cliquez sur "Ok" pour confirmer le lancement.'
		},
		'en_US': {
			'add-ip': 'register a new IP address',
			'add-to-cart' : 'add to restoration cart',
			'aid' : 'account',
			'back': 'back',
			'backup-configure':'Configure',
			'backup-date' : 'last backup',
			'backup-destroy':'Destroy',
			'backup-disable':'Disable',
			'backup-fails' : 'fails count',
			'backup-launch':'Launch backup',
			'backup-location' : 'backup location',
			'backup-new-ip':'Register new IP',
			'backup-reason' : 'reason',
			'backup-ssh-key':'Update SSH key',
			'backup-state' : 'state',
			'con_failed': 'failed',
			'con_success': 'successful',
			'confirm' : 'Are you sure ?',
			'confirm-hostkey-update' : (ip,backup_id) => `Clic "Ok" to confirm IP address "${ip}" is currently associated with "${backup_id}" ?\nWarning : an error may compromise backuped data.`,
			'Disabled_AllBackupsDisabled': 'backups disabled',
			'Disabled_OnlyManualBackups': 'auto disabled',  
			'dump-all-to-trash' : 'dump all versions to trash bin',
			'dump-to-trash' : 'dump to trash bin',
			'dyn-ip' : 'dynamic IP',
			'fail':'failed',
			'failed-save':'save failed',
			'full': 'full',
			'incr': 'incremental',
			'last-reminder' : 'last sent warning',
			'login' : 'login',
			'lost_con': 'Connection lost.\nReload page ?',
			'max' : 'maximum',
			'max-quota' : 'quota limit for',
			'net-diag': 'network diagnostic',
			'new-account': 'new account',
			'new-ip-for': 'New IP address for',
			'not-found': 'not found',
			'partial': 'partial',
			'path-in-cart' : 'Impossible : a child element is in the recovering cart.',
			'ping_nok': 'none',
			'ping_ok': 'received',
			'Reason_archive_canceled_by_user': 'archive canceled by user',
			'Reason_archive_done': 'archive done',
			'Reason_archive_failed': 'archive failed',
			'Reason_backup_canceled_by_user': 'backup canceled by user',
			'Reason_backup_done': 'done',
			'Reason_backup_failed': 'fail',
			'Reason_no_ping': 'no ping',
			'Reason_not_found': 'not found',
			'Reason_nothing_to_do': 'good',
			'Reason_over_quota': 'quota exausted',
			'Reason_restore_canceled_by_user': 'restore canceled by user',
			'Reason_restore_done': 'restore done',
			'Reason_restore_failed': 'restore failed',
			'Reason_unplug': 'disconnection',
			'register-ip-warning': 'WARNING !\nRegister this IP address only if it is permanently associated to this machine.\nContinue ?',
			'registered-ip': 'registered IP address',
			'registered-ip-help': 'this IP address is visited by the server regularly allowing automatic backup.',
			'remove-backup-confirm': (name) => `WARNING !\nYou\'re about to remove "${name}",\nand all its saved files !\nDo you want to continue ? (irreversible)`,
			'rm-backup': 'supprimer ce compte',
			'session-expired': 'Session expired.\nReload page ?',
			'session-expired':'Your session has expired.\nReload page ?',
			'size' : 'size',
			'static-ip' : 'static IP',
			'Status_backup_in_progress': 'in progress',
			'Status_backup_starting': 'starting',
			'Status_idle': 'idle',
			'Status_link_pending': 'link pending',
			'Status_link_running': 'link running',
			'Status_restore_in_progress': 'restore in progress',
			'Status_restore_starting': 'restore starting',
			'successful-change' : 'successfully modified',
			'successful-save' : 'successfully saved',
			'syntax-error': 'Syntax error',
			'uid' : 'user id',
			'unregistered-ip': 'unregistered IP address',
			'unregistered-ip-help': 'this IP address is unknown to the server, backup must be manually triggered.',
			'verbose-dump-warning': 'this process launch a real verbose dump of this account. This may take a long time. Clic "Ok" to confirm operation.'
		}
	};

	var _class = {
		'Reason_backup_done': 'status-success',
		'Reason_unplug': 'status-unplug',
		'Reason_backup_failed': 'status-danger',
		'Reason_no_ping': 'status-warning',
		'Reason_not_found': 'status-warning',
		'Reason_over_quota': 'status-quota',
		'Status_backup_starting': 'bg-success',
		'Status_backup_in_progress': 'bg-success',
		'disabled': 'bg-secondary'
	};

	var _reason = {
		'Reason_nothing_to_do': 'Last backup was successful',
		'Reason_backup_done': 'Backup was successfuly done.',
		'Reason_unplug': 'Host was disconnected during backup.',
		'Reason_backup_failed': 'Backup has failed',
		'Reason_no_ping': 'The host is not responding to ping',
		'Reason_not_found': 'None of the host registered IPs is responding or have a valid host key',
		'Reason_over_quota': 'The maximum autorized disk space use is exceeded for the user',
		'Status_backup_starting': 'backup is starting...',
		'Status_backup_in_progress': 'backup is in progress...',
		'disabled': 'The backup has been disabled.'
	};

	var _actions = {
		0 : ['','',''],
		2 : ['','',''],
		5 : ['','','']
	};

	var _backup_id, // current select path
		_path,		// current catalog directory
		_status_ws,
		_current_ip;
	var	_language = 'en_US';
	var _can_save = false;
	var _backup = false;
	var _manual_backup = false;
	var _idle = false;
	var _backup_num = null;
	var _share = null;
	var _catalog = {};
	var _cart = {};
	var _trash = {};
	var _reloaded = false;

	// méthodes privées
	var _ = function(text)
	{
		if (_language in _text)
			return (text in _text[_language])?_text[_language][text]:text;
		return (text in _text.en_US)?_text.en_US[text]:text;
	}

	var _reload = function()
	{
		if (! _reloaded)
		{
			_reloaded = true; 
			location.reload();
		}
	}
	var _obj2html = function(obj)
	{
		if (typeof obj === 'string' || obj instanceof String)
			return document.createTextNode(obj);
		const el = document.createElement(obj.tag);
		if ('attributes' in obj)
		{
			for (name in obj.attributes)
				el.setAttribute(name,obj.attributes[name]);
		}
		if ('childs' in obj)
		{
			for (child of obj.childs)
				el.appendChild(_obj2html(child));
		}

		return el;
	}

	var _human_size = function(size)
	{
		if (size === null)
			return '?';
		let i = 0;
		let units = {
			'fr_FR': ['octets','Ko','Mo','Go','To','Po'],
			'en_US': ['bytes','Kb','Mb','Gb','Tb','Pb']
		};
		while ((size > 1024) && (i <= 6))
		{
			size = Math.floor(size / 1024);
			i++;
		}
		return `${size} ${units[_language][i]}`;
	};

	var _local_date = function(date)
	{
		return (date === null)?'':(new Date(date * 1000)).toLocaleString()
	}

	var _path_to_array = function(path)
	{
		let arr = path.split('/');

		arr.shift();
		arr[1] = decodeURIComponent(arr[1]);

		return arr;
	}

	var _print_in = function(id,html)
	{
		let element = document.getElementById(id);
		element.innerHTML = html;
	}

	var _print_text_in = function(id,text)
	{
		document.getElementById(id).innerText = text;
	}

	var _change_button = function(id, enable, title = null)
	{
		let button = document.getElementById(id);
		if (enable)
			button.removeAttribute('disabled');
		else
			button.setAttribute('disabled','');
		if (title !== null)
			button.setAttribute('title',title);
	}

	var _blink = function(id)
	{
		let button = document.getElementById(id);
		button.setAttribute('disabled','');
		button.classList.add('working');
	}

	var _unblink = function(id)
	{
		let button = document.getElementById(id);
		button.removeAttribute('disabled');
		button.classList.remove('working');
	}

	var _aja = function(url)
	{
		return aja().on('403',function (obj) {
			if ((! _reloaded) && window.confirm(_('session-expired')))
				_reload();
		});
	}

	var _log = function(data)
	{}

	var _is_child_path_of = function(root, path)
	{
//		console.log(`racine: ${root}, chemin: ${path}`);
		let first = root.indexOf('/');
		if ((first !== -1) && (root.charAt(first + 1) === '*')) // chemin toutes versions
		{
			let prefix = root.substring(0,first + 1);
			let suffix = root.substring(root.indexOf('/',first + 1));
			let start = path.indexOf('/',path.indexOf('/') + 1);
/*			console.log(`étendu - prefix : ${prefix}, suffix: ${suffix}, début: ${start}`);
			console.log(`suffix substr : ${path.substring(start)}`);
			console.log(`suffix substr : ${path.substring(start,start + suffix.length + 1)}`);*/
			return (path.substring(0,prefix.length) === prefix)
				&& ((path.substring(start) === suffix)
				|| (path.substring(start,start + suffix.length + 1) === suffix + '/'));
		}
		// cas général
		return path.substring(0,root.length + 1) === root + '/';
	}

	var _is_trashed = function(path)
	{
		if (path in _trash)
			return true;
		for (root in _trash)
		{
			if (_is_child_path_of(root,path))
				return true;
		}
	}

	var _get_backup_base = function(path)
	{
		let elements = path.split('/');
		return {
			'backup_id': elements[0],
			'num': elements[1] ?? '',
			'share': elements[2] ?? '',
			'path': elements.slice(3).join('/')
		};	
	};

	var _update_host = function()
	{
		if (_backup_id === null)
			return ;
		_change_button('register-ip',false);
		_print_text_in('host-ip','...');
		_print_text_in('ip-status','');
		_print_text_in('status-ip','...');
		_print_text_in('host-user','...');
		_print_text_in('status-ping','...');
		_print_text_in('status-tcp','...');
		_print_text_in('status-ssh','...');
		_print_text_in('status-rsync','...');
		_print_text_in('backup-status','...');
		_print_text_in('backup-reason','...');
		_print_text_in('backup-dead-count','...');
		_print_text_in('lastGood','...');
		_blink('update-host');
		_status_ws.send(JSON.stringify({
			'command':'host',
			'value':_backup_id
		}));
	}

	var _display_host = function(data)
	{
		_current_ip = data.ip;
		_can_save = (data.ip !== null);
		_print_text_in('host-ip',`${data.ip ?? _('not-found')}`);
		if (data.ip === null)
		{
			_print_text_in('ip-status','');
			document.getElementById('ip-status').removeAttribute('title');
			document.getElementById('ip-status').className = '';
		}
		else if (data.known)
		{
			_print_text_in('ip-status',`(${_('registered-ip')})`);
			document.getElementById('ip-status').setAttribute('title',`${_('registered-ip-help')}`);
			document.getElementById('ip-status').className = 'help';
		}
		else
		{
			_print_text_in('ip-status',`(${_('unregistered-ip')})`);
			document.getElementById('ip-status').setAttribute('title',`${_('unregistered-ip-help')}`);
			document.getElementById('ip-status').className = 'help text-warning';
		}
		_print_text_in('status-ip',data.ip);
		_print_text_in('host-user',data.user);
		_print_text_in('status-ping',(data.ping)?_('ping_ok'):_('ping_nok'));
		_print_text_in('status-tcp',(data.tcp)?_('con_success'):_('con_failed'));
		_print_text_in('status-ssh',(data.ssh)?_('con_success'):_('con_failed'));
		_print_text_in('status-rsync',data.rsync);
		_change_button('register-ip',data.ping && data.tcp && data.ssh && (! data.known));
		_update_status();
	}

	var _update_status = function()
	{
		if (_backup_id === null)
			return ;
		_status_ws.send(JSON.stringify({
			'command':'status',
			'value':_backup_id
		}));
	};

	var _display_status = function(data)
	{
		_idle = (data.state === 'Status_idle');
		if (_idle)
		{
			_change_button('full_save',_can_save && (! _manual_backup));
			if ((_backup) && (_path === _backup_id))
			{
				_update_catalog(_path);
				_backup = false;
			}
//			_change_button('stop_save',false);
		}
		else
		{
			_backup = ((data.state === 'Status_backup_starting') || (data.state === 'Status_backup_in_progress'));
			_change_button('full_save',false);
//			_change_button('stop_save',true);
		}
		_print_text_in('backup-status',`${_(data.status)}`);
		_print_text_in('backup-reason',`${(data.reason.length > 0)?_(data.reason):''}`);
		_print_text_in('backup-dead-count',data.deadCnt);
		_print_text_in('lastGood',(data.lastGoodBackupTime === null)?'aucune':`${_local_date(data.lastGoodBackupTime)} (${_(data.type)})`);
		_print_text_in('user-quota',`${_human_size(data.quota)}/${_human_size(data.authorized)} (${Math.round(data.quota * 10000 / data.authorized) / 100}%)`);
	};

	var _update_catalog = function(path)
	{
		if (path === null)
			return ;
		_path = path;
		_aja()
			.method('put')
			.url('/backuppc/catalog')
			.body({'path':_path})
			.on('200',function (catalog) {
				_catalog = catalog;
				_display_catalog()
			})
			.go();
	};

	var _display_catalog = function()
	{
		let base = _get_backup_base(_path);
		let can_delete = (base.num === '') || (base.share === '');
		let can_not_add = (base.num === '')
			|| (base.share === '')
			|| ((Object.keys(_cart).length > 0)
					&& ((base.num !== _backup_num) || (base.share !== _share)));
		let can_not_trash_all = (base.num === '');
		let cwd_trashed = _is_trashed(_path);
		if (! can_not_add)
		{
			for (path in _cart)
			{
				if (can_not_add = (path === _path.substring(0,path.length)))
					break;
			}
		}
		_print_text_in('cwd',(base.num === '')?'':`n°${base.num}${decodeURIComponent(base.share)}/${base.path}`);
		var backup_catalog = document.getElementById('backup-catalog');
		backup_catalog.innerHTML = '';
		let lio = 0;
		document.getElementById('parent-directory').dataset.path =
			((lio = _path.lastIndexOf('/')) === -1)?_path:_path.substring(0,lio);
		for (path in _catalog)
		{
			let trashed = cwd_trashed || _is_trashed(path);
			let data = _catalog[path];
			let child = document.createElement('tr');
			let icon = 'bi-file-earmark';
			let element = 'a';
			let action = ' onclick="backuppc.download_file(this)"';
			if (data.type === 2)
			{
				icon = 'bi-link-45deg';
				element = 'span';
				action = '';
			}
			else if (data.type === 5)
			{
				icon = 'bi-folder2';
				action = ' onclick="backuppc.update_catalog(this)"';
			}
			child.dataset.path = path;
			child.innerHTML = `<td class="catalog-command">
				<button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.add_all_to_trash(this)" title="${_('dump-all-to-trash')}"${(can_not_trash_all || trashed)?' disabled':''}><sup>*</sup></button>
				<button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.add_to_trash(this)" title="${_('dump-to-trash')}"${(trashed)?' disabled':''}></button>
				<button type="button" class="btn btn-primary btn-sm bi-cart-plus" onclick="backuppc.add_to_cart(this)" title="${_('add-to-cart')}"${(can_not_add || trashed)?' disabled':''}></button>
			</td>
			<td class="catalog-name"><${element} class="${icon}${(trashed)?' text-secondary text-decoration-line-through':''}"${action}> ${data.label.escapeHTML()}</${element}></td>
			<td class="catalog-size">${(data.size === 0)?'':_human_size(data.size)}</td>
			<td class="catalog-date">${_local_date(data.date)}</td>`;
			backup_catalog.appendChild(child);
		}
	};

	var _update_cart = function()
	{
		if (Object.keys(_cart).length === 0)
			_print_text_in('backup-share','');
		else
			_print_text_in('backup-share',`${_('backup-location')} : n°${_backup_num}:${decodeURIComponent(_share)}`);
		var backup_cart = document.getElementById('backup-cart');
		backup_cart.innerHTML = '';
		for (path in _cart)
		{
			let child = document.createElement('tr');
			child.dataset.path = path;
			child.innerHTML = `
			<td class="one-button"><button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" onclick="backuppc.remove_from_cart(this)"></button></td>
			<td class="catalog-name">${path.split('/').slice(3).join('/')}</td>
			<td class="catalog-size">${_human_size(_cart[path].size)}</td>
			<td class="catalog-date">${(new Date(_cart[path].date * 1000)).toLocaleString()}</td>`;
			backup_cart.appendChild(child);
		}
		document.getElementById('cart-count').innerText = Object.keys(_cart).length;
		_change_button('backup-create-zip',Object.keys(_cart).length > 0);
//		_change_button('backup-replace-files',Object.keys(_cart).length > 0);
	}

	var _empty_cart = function()
	{
		var update = false;
		for (path in _cart)
		{
			update = update || (path === _path.substring(0,path.length));
			delete _cart[path];
		}
		_update_cart();
		if (update)
			_display_catalog();
	};

	var _update_trash = function()
	{
		var queue = document.getElementById('backup-delete-queue');
		queue.innerHTML = '';
		for (path in _trash)
		{
			let base = _get_backup_base(path);
			let child = document.createElement('tr');
			child.dataset.path = path;
			child.innerHTML = `
			<td><button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" onclick="backuppc.remove_from_trash(this)"></button></td>
			<td class="backup-number">n°${base.num}</td>
			<td class="catalog-name">${decodeURIComponent(base.share)}</td>
			<td class="catalog-name">${base.path}</td>`;
			queue.appendChild(child);
		}
		document.getElementById('trash-count').innerText = Object.keys(_trash).length;
		_change_button('empty-trash',Object.keys(_trash).length > 0);
	}

	var _update_archives = function()
	{
		_aja()
			.url('/backuppc/list_archives')
			.on('200',function (list) {
				let backup_archives = document.getElementById('backup-archives');
				backup_archives.innerHTML = '';
				for (let name in list)
				{
					let child = document.createElement('tr');
					child.dataset.name = name;
					child.innerHTML = `
					<td><button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.delete_archive('${name}')"></button></td>
					<td><a class="link-primary" download="${name}" href="/backuppc/download_archive:${name}"> ${name}</a></td>
					<td>${_human_size(list[name].size)}</td>
					<td>${(new Date(list[name].date * 1000)).toLocaleString()}</td>`;
					backup_archives.appendChild(child);
				}
			})
			.go();
	}

	var _update_config = function()
	{
		_aja()
			.method('get')
			.url(`/backuppc/read_configuration:${_backup_id}`)
			.body({'path':_path})
			.on('200',function (config) {
				document.getElementById('saved-paths').value = config.saved;
				document.getElementById('excluded-paths').value = config.excluded;
			})
			.on('422', function (message) {
				alert(message);
			})
			.go();
	};

	// mise à jour de la liste des sauvegardes
	var _update_backups_list = function()
	{
		_aja()
			.method('get')
			.url('/backups')
			.on('200',function (data) {
				_print_text_in('last-backups-update',_local_date(Math.round(Date.now() / 1000)));
				let body = document.getElementById('admin-backups-list');
				let counts = [0,0,0,0,0];
				body.innerHTML = '';
				for (aid in data)
				{
					let state = (data[aid]['disabled'])?'disabled':data[aid]['status'];
					let child = document.createElement('tr');
					switch (state) {
						case 'Reason_unplug':
							counts[0]++;
							break;
						case 'Reason_backup_failed':
							counts[1]++;
							break;
						case 'Reason_not_found':
							counts[2]++;
							break;
						case 'Status_backup_starting':
						case 'Status_backup_in_progress':
							counts[3]++;
							break;
						case 'disabled':
							counts[4]++;
							break;
					}
					if (state in _class)
						child.classList.add(_class[state]);
					child.innerHTML = `<td data-key="${aid}" class="cell-center">
						<button type="button" class="btn btn-success btn-sm bi-caret-right" onclick="backuppc.launch_backup(this)" title="${_('launch-backup')}"></button>
						<button type="button" class="btn btn-primary btn-sm bi-broadcast" onclick="backuppc.check_access(this)" title="${_('net-diag')}"></button>
						<button type="button" class="btn btn-primary btn-sm bi-tools" onclick="backuppc.edit_backup(this)" title="${_('config-backup')}"></button>
					</td>
					<td>${aid}</td>
					<td class="cell-login">${data[aid]['system'] ?? '-'}</td>
					<td class="cell-login">${data[aid]['user_id']}</td>
					<td class="cell-login">${data[aid]['ssh_user']}</td>
					<td class="cell-state" title="${data[aid]['error'] ?? _reason[state]}">${_(state)}</td>
					<td class="catalog-date">${_local_date(data[aid]['lastGoodBackupTime'] ?? 0)}</td>
					<td class="cell-count">${data[aid]['deadCnt'] ?? '0'}</td>
					<td class="ip-address"><span class="bi-question"></span></td>
					<td class="diag-ping"><span class="bi-question"></span></td>
					<td class="diag-tcp"><span class="bi-question"></span></td>
					<td class="diag-ssh"><span class="bi-question"></span></td>
					<td class="diag-rsync"><span class="bi-question"></span></td>`;
					body.appendChild(child);
				}
				document.getElementById('backups-total').innerText = `total : ${Object.keys(data).length}`;
				document.getElementById('backups-running').innerText = `${_('Status_backup_in_progress')} : ${counts[3]}`;
				document.getElementById('backups-unplug').innerText = `${_('Reason_unplug')} : ${counts[0]}`;
				document.getElementById('backups-fail').innerText = `${_('Reason_backup_failed')} : ${counts[1]}`;
				document.getElementById('backups-not-found').innerText = `${_('Reason_not_found')} : ${counts[2]}`;
			})
			.go();		
	}

	// mise à jour de la liste des utilisateurs
	var _update_users_list = function()
	{
		_aja()
			.method('get')
			.url('/users')
			.on('200',function (data) {
				_print_text_in('last-users-update',_local_date(Math.round(Date.now() / 1000)));
				var users_list = document.getElementById('admin-users-list');
				users_list.innerHTML = '';
				for (key in data)
				{
					let child = document.createElement('tr');
					if (data[key]['quota'] >  data[key]['max_quota'])
						child.classList.add('bg-danger');
					child.dataset.key = key;
					child.innerHTML = `<td></td>
					<td>${key}</td>
					<td data-key="${key}" data-index="quota" class="catalog-size">${_human_size(data[key]['quota'])}</td>
					<td data-key="${key}" data-value="${data[key]['max_quota']}" class="catalog-size">
						${_human_size(data[key]['max_quota'] ?? 0)}
						<button type="button" class="btn btn-primary btn-sm bi-pen" onclick="backuppc.edit_quota(this.parentElement)"></button>
					</td>
					<td data-key="${key}" class="catalog-date">${(data[key]['message_time'] === null)?'-':_local_date(data[key]['message_time'])}</td>`;
					users_list.appendChild(child);
				}
			})
			.go();
	}

	// mise à jour de la liste des utilisateurs
	var _update_ip_addresses_list = function()
	{
		_aja()
			.method('get')
			.url('/ip-addresses')
			.on('200',function (data) {
				_print_text_in('last-ip-addresses-update',_local_date(Math.round(Date.now() / 1000)));
				var list = document.getElementById('admin-ip-addresses-list');
				list.innerHTML = '';
				for (key in data)
				{
					let child = document.createElement('tr');
					child.dataset.ip = data[key]['ip'];
					child.dataset.backup_id = data[key]['backup_id'];
					child.innerHTML = `<td class="cell-center">
						<button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.remove_ip(this)"></button>
					</td>
					<td data-index="backup_id">${data[key]['backup_id']}</td>
					<td data-index="ip" class="ip-address">${data[key]['ip']}</td>
					<td data-index="used" class="cell-count">${data[key]['used']}</td>`;
					list.appendChild(child);
				}
			})
			.go();
	}

	var _close_tab = function(backup_id)
	{
		const tab = document.getElementById(`${backup_id}-tab`);
		const contents = document.getElementById(`edit-${backup_id}`);
		bootstrap.Tab.getInstance(tab).dispose();
		tab.remove();
		contents.remove();
		const backups = new bootstrap.Tab(document.getElementById('backups-tab'));
		backups.show();
	}

	// constructeur
	function construct(language)
	{
		_language = language;
		_status_ws = new (BackupPCWebSocket())('/websocket/status');
		_status_ws.onopen = function (event) {
			_update_host();
		}
		_status_ws.onmessage = function (event) {
//			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'unauthorized')
			{
				window.confirm(obj.data)
				_reload();
			}
			else if (obj.name === 'log')
				console.log(obj.data);
			else if (obj.name === 'error')
				window.alert(`erreur : ${obj.data}`);
			else if (obj.name === 'message')
				window.alert(obj.data);
			else if (obj.name === 'next_wakeup')
				_print_text_in('next-wakeup',(new Date(obj.data * 1000)).toLocaleString());
			else if (obj.name === 'host')
			{
				_display_host(obj.data);
				_unblink('update-host');
			}
			else if (obj.name === 'status')
				_display_status(obj.data);
			else
				console.log(obj);
		}
		_status_ws.onclose = function (event) {
			if (window.confirm(_('lost_con')))
				_reload();
		}
		_aja()
			.url('/backuppc/list')
			.on('200',function (list) {
				if (list.length === 0)
					return ;
				_backup_id = null;
				var select = document.getElementById('user-backups-list');
				for (backup_id of list)
				{
					let option = document.createElement('option');
					option.value = backup_id;
					option.text = backup_id;
					if (_backup_id === null)
					{
						_backup_id = backup_id;
						option.selected = true;
					}
					select.add(option);
				}
				_update_catalog(_backup_id);
				_update_archives();
				_update_config(_backup_id);
				_status_ws.connect();
			})
			.go();
		if (document.getElementById('admin-backups') !== null)
		{
			_update_backups_list();
			_update_ip_addresses_list();
			_update_users_list();
		}
	}

	// méthodes publiques

	// déconnecte l'utilisateur
	construct.prototype.logout = function()
	{
		_aja()
			.url('/logout')
			.on('200', function (data) {
				_reload();
			})
			.go();
	}

	// met à jour les données lorsque l'identifiant de sauvegarde choisi change
	construct.prototype.update_all = function(backup_id)
	{
		_backup_id = backup_id;
		_update_host();
		_update_catalog(backup_id);
		_update_archives();
		_update_config();
	}

	// met à jour les diagnostique réseau pour le compte actuel
	construct.prototype.update_host = function()
	{
		_update_host();
	}

	// enregistre l'IP actuelle
	construct.prototype.register_ip = function()
	{
		if (! window.confirm(_('register-ip-warning')))
			return;
		if (_current_ip === null)
		{
			alert('current IP is null');
			return;
		}
		_aja()
			.method('get')
			.url(`/ip-addresses/register:${_backup_id},${_current_ip}`)
			.on('200',function (data) {
				_update_host();
			})
			.on('400',function (data) {
				alert(data);
			})
			.go();
	}


	/* mise à jour du catalogue des fichiers du nouveau chemin contenu dans l'attribut
	   dataset.path de la ligne de tableau (tr) de l'élément HTML passé en paramètre.*/
	construct.prototype.update_catalog = function(obj)
	{
		_update_catalog(obj.parentElement.parentElement.dataset.path);
	};

	/* mise à jour du catalogue des fichiers du nouveau chemin contenu dans l'attribut
	   dataset.path de l'élément HTML passé en paramètre.*/	
	construct.prototype.update_catalog_from_this = function(obj)
	{
		_update_catalog(obj.dataset.path);
	};

	construct.prototype.go_to_path = function(path)
	{
		_update_catalog(path);
	};

	/* ajout d'un chemin au panier de récupération
	   les chemin doivent tous provenir de la même sauvegarde (même numéro)
	   et du même partage (prérequi backuppc).
	   Si un chemin provenant d'une autre sauvegarde est ajouté le panier est vidé avant.*/
	construct.prototype.add_to_cart = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		let base = _get_backup_base(path);
		if (Object.keys(_cart).length === 0)
		{
			_backup_num = base.num;
			_share = base.share
			_cart[path] = _catalog[path];
			_update_cart();
		}
		else if ((! (path in _cart))
			&& (base.num === _backup_num)
			&& (base.share === _share))
		{
			for (p in _cart)
			{
				if (path === p.substring(0,path.length))
					delete _cart[p];
			}
			_cart[path] = _catalog[path];
			_update_cart();
		}
	};

	/* enlever un chemin du panier de récupération */ 
	construct.prototype.remove_from_cart = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		if (path in _cart)
		{
			delete _cart[path];
			_update_cart();
			if ((path === _path.substring(0,path.length))
				|| (Object.keys(_cart).length === 0))
				_display_catalog();
			if (Object.keys(_cart).length === 0)
			{
				_change_button('backup-create-zip',false);
//				_change_button('backup-replace-files',false);
			}
		}
	};

	/* vider le panier de récupération */
	construct.prototype.empty_cart = function()
	{
		_empty_cart();
	};

	/* créer sur le serveur une archive zip téléchargeable des fichiers dans le panier
	   de récupération */
	construct.prototype.create_zip = function()
	{
		var request = {
			'backup_id' : _backup_id,
			'backup_num' : _backup_num,
			'share' : _share,
			'paths' : []
		}
		let prefix_len = _backup_id.length + _backup_num.length + _share.length + 2;
		for (path in _cart)
			request.paths.push(path.substring(prefix_len));
		let ws = new (BackupPCWebSocket())(`/websocket/zipCreate`);
		ws.onopen = function () {
			_blink('backup-create-zip');
			this.send(JSON.stringify(request));
		}
		ws.onclose = function () {
			_unblink('backup-create-zip');
			_update_archives();
			_empty_cart();
		}
		ws.onmessage = function (event) {
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
		}
		ws.connect();
	};

	/* suppression d'une archive zip sur le serveur */
	construct.prototype.delete_archive = function(name)
	{
		_aja()
			.url(`/backuppc/delete_archive:${name}`)
			.on('200',function (data) {
				_update_archives();
			})
			.go();
	};

	/* démarrer une sauvegarde manuelle */
	construct.prototype.start_backup = function()
	{
		var error = '';
//		_update_status();
		if (! _idle)
			return false;
		let ws = new (BackupPCWebSocket())(`/websocket/dump:${_backup_id}`);
		ws.onopen = function () {
			_manual_backup = true;
			_blink('full_save');
//			_change_button('stop_save',true);
		}
		ws.onclose = function () {
			_unblink('full_save');
			_change_button('full_save',true);
//			_change_button('stop_save',false);
			_update_status();
			if (_path === _backup_id)
				_update_catalog(_path);			
			_manual_backup = false;
		}
		ws.onmessage = function (event) {
			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
			else if (obj.name === 'message')
				window.alert(obj.data);
		}
		ws.connect();
	};

	construct.prototype.add_to_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		for (p in _cart)
		{
			if (_is_child_path_of(path,p))
			{
				window.alert(_('path-in-cart'));
				return;
			}
		}
		_trash[path] = 0;
		obj.parentElement.querySelectorAll('button').forEach(
			function(node, index) {
				node.setAttribute('disabled','');
			}
		);
		obj.parentElement.parentElement.querySelector('.catalog-name').firstChild.classList.add('text-secondary','text-decoration-line-through');
		_update_trash();
	};

	construct.prototype.add_all_to_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		let parts = path.split('/');
		parts[1] = '*';
		let wild_path = parts.join('/');
		for (p in _cart)
		{
			if (_is_child_path_of(wild_path,p))
			{
				window.alert(_('path-in-cart'));
				return;
			}
		}
		for (p in _trash)
		{
			if (_is_child_path_of(wild_path,p))
				delete _trash[p];
		}
		_trash[wild_path] = 0;
		obj.parentElement.querySelectorAll('button').forEach(
			function(node, index) {
				node.setAttribute('disabled','');
			}
		);
		obj.parentElement.parentElement.querySelector('.catalog-name').firstChild.classList.add('text-secondary','text-decoration-line-through');
		_update_trash();
	};

	construct.prototype.remove_from_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		if (path in _trash)
		{
			delete _trash[path];
			_update_trash();
			if ((path === _path.substring(0,path.length))
				|| (Object.keys(_trash).length === 0))
				_display_catalog();
		}
	};

	construct.prototype.empty_trash = function()
	{
		if (! window.confirm(_('confirm')))
			return false;
		var paths = [];
		for (path in _trash)
			paths.push(path);
		let ws = new (BackupPCWebSocket())(`/websocket/trash`);
		ws.onopen = function () {
			_blink('empty-trash');
			this.send(JSON.stringify(paths));
		}
		ws.onclose = function () {
			_unblink('empty-trash');
			_trash = [];
			_update_trash();
			_update_status();
			_update_catalog(_path);
		}
		ws.onmessage = function (event) {
//			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
		}
		ws.connect();
	}

	construct.prototype.download_file = function(obj)
	{
		window.open(`/backuppc/download:${encodeURI(obj.parentElement.parentElement.dataset.path)}`);
	}

	construct.prototype.write_config = function()
	{
		_aja()
			.method('put')
			.url(`/write_configuration:${_backup_id}`)
			.body({
				'saved':document.getElementById('saved-paths').value,
				'excluded':document.getElementById('excluded-paths').value,
			})
			.on('200',function (obj) {
				window.alert(obj.data);
			})
			.go();
	}

	construct.prototype.launch_backup = function(element)
	{
		const backup_id = element.parentElement.dataset.key;
		element.setAttribute('disabled','');
		element.classList.add('working');
		_aja()
			.method('get')
			.url(`/backups/launch:${backup_id}`)
			.on('200',function (data) {
				element.removeAttribute('disabled');
				element.classList.remove('working');
				setTimeout(_update_backups_list,1000);
			})
			.go();		
	}

	construct.prototype.check_access = function(element)
	{
		element.setAttribute('disabled','');
		element.classList.add('working');
		_aja()
			.method('get')
			.url(`/access:${element.parentElement.dataset.key}`)
			.on('200',function (data) {
				tr = element.parentElement.parentElement;
				tr.querySelector('.ip-address').innerText = data['ip'];
				tr.querySelector('.diag-ping').firstChild.className = (data['ping'])?'text-success bi-check-lg':'text-danger bi-x-lg';
				tr.querySelector('.diag-tcp').firstChild.className = (data['tcp22'])?'text-success bi-check-lg':'text-danger bi-x-lg';
				tr.querySelector('.diag-ssh').firstChild.className = (data['ssh'])?'text-success bi-check-lg':'text-danger bi-x-lg';
				tr.querySelector('.diag-rsync').innerText = data['rsync'];
				element.removeAttribute('disabled');
				element.classList.remove('working');
			})
			.go();		
	}

	construct.prototype.edit_backup = function(element)
	{
		const backup_id = element.parentElement.dataset.key;
		if (document.getElementById(`${backup_id}-tab`) !== null)
		{
			(new bootstrap.Tab(document.getElementById(`${backup_id}-tab`))).show();
			return;
		}
		const admin_tabs = document.getElementById('admin-backups');
		const admin_contents = document.getElementById('admin-backups-content');
		const tab = document.createElement('li');
		tab.className = 'nav_item';
		const button = document.createElement('button');
		button.className = 'nav-link';
		button.id = `${backup_id}-tab`;
		button.innerText = backup_id;
		button.setAttribute('data-bs-target',`#edit-${backup_id}`);
		tab.appendChild(button);
/*		const close_b = document.createElement('span');
		close_b.className = 'bi-x-square';
		tab.appendChild(close_b);*/
		const tab_contents = document.createElement('div');
		tab_contents.className = 'tab-pane fade flex-container';
		tab_contents.id = `edit-${backup_id}`;
		tab_contents.setAttribute('role','tabpanel');
		tab_contents.setAttribute('aria-labelledby',`${backup_id}-tab`);
		admin_contents.appendChild(tab_contents);
		admin_tabs.appendChild(tab);
		const tabTrigger = new bootstrap.Tab(button)
		button.addEventListener('click', event => {
			event.preventDefault();
			tabTrigger.show();
		});
		tabTrigger.show();
		_aja()
			.method('get')
			.type('html')
			.url('/template:edit-backup')
			.on('200',function (data) {
				tab_contents.innerHTML = data;
				tab_contents.querySelectorAll('button').forEach(
					function (node,index) {
						node.setAttribute('data-backup_id',backup_id);
					}
				);
				_aja()
					.method('get')
					.url(`/backups/get:${backup_id}`)
					.on('200',function (data) {
						for (name in data)
						{
							const el = tab_contents.querySelector(`[name=${name}]`);
							if (el === null)
								continue;
							if (el.type === 'checkbox')
								el.checked = data[name];
							else
								el.value = data[name];
						}
					})
					.on('422', function (message) {
						alert(message);
					})
					.go();
			})
			.go();
	}

	construct.prototype.new_backup = function(element)
	{
		if (document.getElementById('new-account-tab') !== null)
		{
			(new bootstrap.Tab(document.getElementById('new-account-tab'))).show();
			return;
		}
		const admin_tabs = document.getElementById('admin-backups');
		const admin_contents = document.getElementById('admin-backups-content');
		const tab = document.createElement('li');
		tab.className = 'nav_item';
		const button = document.createElement('button');
		button.className = 'nav-link';
		button.id = 'new-account-tab';
		button.innerText = _('new-account');
		button.setAttribute('data-bs-target','#edit-new-account');
		tab.appendChild(button);
		const tab_contents = document.createElement('div');
		tab_contents.className = 'tab-pane fade flex-container';
		tab_contents.id = 'edit-new-account';
		tab_contents.setAttribute('role','tabpanel');
		tab_contents.setAttribute('aria-labelledby','new-account-tab');
		admin_contents.appendChild(tab_contents);
		admin_tabs.appendChild(tab);
		const tabTrigger = new bootstrap.Tab(button)
		button.addEventListener('click', event => {
			event.preventDefault();
			tabTrigger.show();
		});
		tabTrigger.show();
		_aja()
			.method('get')
			.type('html')
			.url('/template:new-backup')
			.on('200',function (data) {
				tab_contents.innerHTML = data;
/*				tab_contents.querySelectorAll('button').forEach(
					function (node,index) {
						node.setAttribute('data-backup_id',backup_id);
					}
				);*/
/*				_aja()
					.method('get')
					.url(`/backups/get:${backup_id}`)
					.on('200',function (data) {
						for (name in data)
						{
							const el = tab_contents.querySelector(`[name=${name}]`);
							if (el === null)
								continue;
							if (el.type === 'checkbox')
								el.checked = data[name];
							else
								el.value = data[name];
						}
					})
					.on('422', function (message) {
						alert(message);
					})
					.go();*/
			})
			.go();
	}

	construct.prototype.close_tab = function(element)
	{
		_close_tab(element.dataset.backup_id);
	}

	construct.prototype.close_tab_new = function()
	{
		_close_tab('new-account');
	}

	construct.prototype.save_backup = function(element)
	{
		const backup_id = element.dataset.backup_id;
		element.setAttribute('disabled','');
		element.classList.add('working');
		const tab_contents = document.getElementById(`edit-${backup_id}`);
		const fields = tab_contents.querySelectorAll('[name]:not([readonly])');
		const data = {};
		for (field of fields)
		{
			if (field.type === 'checkbox')
				data[field.getAttribute('name')] = field.checked;
			else
				data[field.getAttribute('name')] = field.value;
		}
		_aja()
			.method('put')
			.url(`/backups/save:${backup_id}`)
			.body(data)
			.on('200',function (obj) {
				element.removeAttribute('disabled');
				element.classList.remove('working');
				window.alert(_('successful-save'));
				_update_ip_addresses_list();
				_update_backups_list();
			})
			.on('400',function (obj) {
				let data = JSON.parse(obj);
				element.removeAttribute('disabled');
				element.classList.remove('working');
				window.alert(`${_('failed-save')}\n${data.message}`);
			})
			.go();

	}

	construct.prototype.destroy_backup = function(element)
	{
		const backup_id = element.dataset.backup_id;
		if (! window.confirm(_('remove-backup-confirm')(backup_id)))
			return;
		element.setAttribute('disabled','');
		element.classList.add('working');
		_aja()
			.method('get')
			.url(`/backups/remove:${backup_id}`)
			.on('200',function (data) {
				element.removeAttribute('disabled');
				element.classList.remove('working');
				_update_backups_list();
				_update_ip_addresses_list();
				_close_tab(backup_id);
			})
			.go();
	}

	construct.prototype.remove_ip = function(element)
	{
		if (! window.confirm(_('confirm')))
			return;
		element.setAttribute('disabled','');
		element.classList.add('working');
		let dataset = element.parentElement.parentElement.dataset;
		_aja()
			.method('get')
			.url(`/ip-addresses/remove:${dataset.backup_id},${dataset.ip}`)
			.on('200',function (data) {
				_update_ip_addresses_list();
				element.removeAttribute('disabled');
				element.classList.remove('working');
			})
			.go();
	}

	construct.prototype.update_backups_list = function()
	{
		_update_backups_list();
	}

	construct.prototype.update_users_list = function()
	{
		_update_users_list();
	}

	construct.prototype.update_ip_addresses_list = function()
	{
		_update_ip_addresses_list();
	}

	construct.prototype.edit_quota = function(element)
	{
		let max_quota = window.prompt(`${_('max-quota')} ${element.dataset.key}`,_human_size(element.dataset.value));
		if (max_quota === null)
			return;
		_aja()
			.method('get')
			.url(`/users/set-max-quota:${element.dataset.key},${max_quota}`)
			.on('200',function (data) {
				if (data.name === 'error')
					window.confirm(`erreur : ${data.data}`);
				else if (data.name === 'message') {
					_update_users_list();
				}
			})
			.go();
	}

	construct.prototype.in_depth_diagnose = function(element)
	{
		const backup_id = element.dataset.backup_id;
		const output = document.getElementById(`edit-${backup_id}`).querySelector('.console');
		output.innerHTML = '';
		let ws = new (BackupPCWebSocket())(`/websocket/diagnose:${backup_id}`);
		ws.onopen = function () {
		}
		ws.onclose = function () {
		}
		ws.onmessage = function (event) {
//			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'line')
			{
				el = document.createElement(obj.tag);
				if ('cls' in obj)
					el.className = obj.cls;
				el.innerText = obj.txt;
				output.appendChild(el);
			}
			else
				console.log(obj);
		}
		ws.connect();
	}

	construct.prototype.verboseDump = function(element)
	{
		if (! window.confirm(_('verbose-dump-warning')))
			return;
		const backup_id = element.dataset.backup_id;
		const output = document.getElementById(`edit-${backup_id}`).querySelector('.console');
		output.innerHTML = '';
		let ws = new (BackupPCWebSocket())(`/websocket/verboseDump:${backup_id}`);
		ws.onopen = function () {
			element.setAttribute('disabled','');
			element.classList.add('working');
		}
		ws.onclose = function () {
			element.removeAttribute('disabled');
			element.classList.remove('working');
		}
		ws.onmessage = function (event) {
//			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'line')
			{
				el = document.createElement(obj.tag);
				if ('cls' in obj)
					el.className = obj.cls;
				el.innerText = obj.txt;
				output.appendChild(el);
			}
			else
				console.log(obj);
		}
		ws.connect();
	}

	construct.prototype.update_hostkey = function(element)
	{
		const backup_id = element.dataset.backup_id;
		_aja()
			.method('get')
			.url(`/backups/find-hostkey:${backup_id}`)
			.on('200',function (data) {
				if (data.name === 'error')
					window.confirm(`erreur : ${data.data}`);
				else {
					if (! window.confirm(`${_('confirm-hostkey-update')(data.ip,backup_id)}`))
						return;
					_aja()
						.method('put')
						.url(`/backups/update-hostkey:${backup_id}`)
						.body({
							'ip': data.ip,
							'key': data.key
						})
						.on('200',function (obj) {
							if (obj.name === 'error')
								window.confirm(`erreur : ${obj.data}`);
							else {
								document.getElementById('ssh_key').value = data.key;
								window.alert(`${_('successful-change')}`);
							}
						})
						.go();
				}
			})
			.go();
	}

	construct.prototype.new_account_update_id = function()
	{
		document.getElementById('new-account-backup-id').value = 
			`${document.getElementById('new-account-owner').value}_${document.getElementById('new-account-hostname').value}`;
	}

	construct.prototype.new_account_find_host_key = function()
	{
		const ip = document.getElementById('new-account-ip').value;
		if (ip.length === 0)
		{
			windows.alert('missing host IP');
			return ;
		}
		_aja()
			.method('get')
			.url(`/backups/find-ip-hostkey:${ip}`)
			.on('200',function (data) {
				if (data.name === 'error')
					window.confirm(`erreur : ${data.data}`);
				else
					document.getElementById('new-account-ssh-key').value = data.key;
			})
			.go();		
	}

	construct.prototype.new_account_record = function()
	{
		const tab_contents = document.getElementById('edit-new-account');
		const fields = tab_contents.querySelectorAll('[name]:not([readonly])');
		const data = {};
		for (field of fields)
			data[field.getAttribute('name')] = field.value;
		_aja()
			.method('put')
			.url('/backups/record')
			.body(data)
			.on('200',function (data) {
				_update_backups_list();
				_update_users_list();
				_update_ip_addresses_list();
				_close_tab('new-account');
			})
			.on('500',function (data) {
				window.alert(data);
			})
			.go();
	}

	return construct;
}());
